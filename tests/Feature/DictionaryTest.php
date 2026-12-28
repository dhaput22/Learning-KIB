<?php

namespace Tests\Feature;

use App\Models\DictionaryEntry;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Unit;
use App\Models\User;
use App\Support\Dictionary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DictionaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create());
    }

    /**
     * @param  array<string, string>  $indonesian  kata Indonesia => definisi Inggrisnya
     * @param  list<string>  $suggestions
     * @param  list<string>  $wiktionary
     */
    private function fakeServices(string $word, array $indonesian, array $suggestions, array $wiktionary = [], int $translationStatus = 200): void
    {
        $fakes = [
            "freedictionaryapi.com/api/v1/entries/en/{$word}*" => Http::response(['entries' => [[
                'partOfSpeech' => 'noun',
                'pronunciations' => [
                    ['type' => 'ipa', 'text' => '/uk/', 'tags' => ['UK']],
                    ['type' => 'ipa', 'text' => '/us/', 'tags' => ['General American']],
                ],
                'senses' => [
                    ['definition' => 'Old meaning.', 'tags' => ['obsolete']],
                    ['definition' => 'A thing.', 'tags' => [], 'examples' => ['I see it.'], 'translations' => array_map(
                        fn (string $w) => ['language' => ['code' => 'id'], 'word' => $w],
                        $wiktionary,
                    )],
                ],
            ]]]),
            'api.mymemory.translated.net/*' => Http::response([
                'responseStatus' => $translationStatus,
                'matches' => array_map(fn (string $t) => ['segment' => ucfirst($word), 'translation' => $t], $suggestions),
            ]),
        ];
        foreach ($indonesian as $id => $definition) {
            $fakes["freedictionaryapi.com/api/v1/entries/id/{$id}"] = Http::response(['entries' => [['senses' => [['definition' => $definition]]]]]);
        }
        $fakes['freedictionaryapi.com/api/v1/entries/id/*'] = Http::response(['entries' => []]);
        Http::fake($fakes);
    }

    public function test_wrong_suggestions_are_rejected_and_result_is_stored(): void
    {
        $this->fakeServices('apple', ['apel' => '(botany) apple (fruit)'], ['rexo eternus', 'Apple', 'APEL']);

        $this->get('/kamus?q=%20Apple!')
            ->assertInertia(fn (Assert $page) => $page
                ->component('dictionary')
                ->where('status', 'ok')
                ->where('entry.word', 'apple')
                ->where('entry.translation', 'apel')
                ->where('entry.translation_verified', true)
                ->where('entry.phonetic', '/us/')
                ->has('entry.meanings.0.definitions', 1)
                ->where('entry.meanings.0.definitions.0.example', 'I see it.')
                // Alamat ini sudah dicocokkan dengan berkas asli di Wikimedia Commons.
                ->where('entry.audio.url', 'https://upload.wikimedia.org/wikipedia/commons/transcoded/9/9a/En-us-apple.ogg/En-us-apple.ogg.mp3'));

        $sent = count(Http::recorded());
        $this->get('/kamus?q=apple')->assertInertia(fn (Assert $page) => $page->where('entry.translation', 'apel'));
        $this->assertCount($sent, Http::recorded());
        $this->assertSame(1, DictionaryEntry::count());
    }

    public function test_common_meaning_beats_side_meaning(): void
    {
        $this->fakeServices('friend', ['teman' => 'friend', 'pacar' => 'boyfriend, girlfriend'], ['teman'], ['pacar']);

        $this->get('/kamus?q=friend')->assertInertia(fn (Assert $page) => $page->where('entry.translation', 'teman'));
    }

    public function test_unverified_translation_is_flagged(): void
    {
        $this->fakeServices('improve', [], ['tingkatkan', 'tingkatkan', 'aneh']);

        $this->get('/kamus?q=improve')->assertInertia(fn (Assert $page) => $page
            ->where('entry.translation', 'tingkatkan')
            ->where('entry.translation_verified', false));
    }

    public function test_teacher_meaning_wins(): void
    {
        $unit = Unit::create(['level_id' => Level::create(['name' => 'Beginner'])->id, 'title' => 'U']);
        Lesson::create(['unit_id' => $unit->id, 'title' => 'L', 'is_published' => true])
            ->syncBlocks([['type' => 'vocabulary', 'data' => ['items' => [['text' => 'Run', 'meaning' => 'berlari']]]]]);
        $this->fakeServices('run', [], ['mengalir', 'mengalir']);

        $this->get('/kamus?q=run')->assertInertia(fn (Assert $page) => $page
            ->where('entry.translation', 'berlari')
            ->where('entry.translation_verified', true));
    }

    public function test_result_is_not_stored_when_translation_quota_is_used_up(): void
    {
        $this->fakeServices('book', [], [], translationStatus: 429);

        $this->get('/kamus?q=book')->assertInertia(fn (Assert $page) => $page
            ->where('status', 'ok')->where('entry.translation', null));
        $this->assertSame(0, DictionaryEntry::count());
    }

    public function test_unknown_word_outage_and_invalid_input(): void
    {
        Http::fake([
            '*/entries/en/asdfgh*' => Http::response(['entries' => []]),
            '*/entries/en/offline*' => Http::failedConnection(),
            '*' => Http::response(['responseStatus' => 200, 'matches' => []]),
        ]);

        $this->get('/kamus?q=asdfgh')->assertInertia(fn (Assert $page) => $page->where('status', 'not_found')->where('entry', null));
        $this->get('/kamus?q=offline')->assertInertia(fn (Assert $page) => $page->where('status', 'unavailable'));

        $sent = count(Http::recorded());
        $this->get('/kamus?q=asdfgh')->assertInertia(fn (Assert $page) => $page->where('status', 'not_found'));
        $this->get('/kamus?q=../etc/passwd')->assertInertia(fn (Assert $page) => $page->where('status', 'invalid'));
        $this->get('/kamus?q[]=x')->assertOk();
        $this->get('/kamus')->assertInertia(fn (Assert $page) => $page->where('status', null));
        $this->assertCount($sent, Http::recorded());
    }

    public function test_base_word_is_found_for_inflected_forms(): void
    {
        $entry = fn (string $text) => new DictionaryEntry(['word' => 'x', 'meanings' => [['part_of_speech' => 'verb', 'definitions' => [['text' => $text, 'example' => null]]]]]);

        $this->assertSame('go', Dictionary::baseWord($entry('simple past of go')));
        $this->assertSame('teacher', Dictionary::baseWord($entry('plural of teacher')));
        $this->assertNull(Dictionary::baseWord($entry('A round fruit of the genus Malus.')));
        $this->assertNull(Dictionary::baseWord(new DictionaryEntry(['word' => 'x', 'meanings' => []])));
    }

    public function test_guests_cannot_use_the_dictionary(): void
    {
        auth()->logout();
        $this->get('/kamus?q=apple')->assertRedirect(route('login'));
    }
}
