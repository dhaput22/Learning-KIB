export type UnitSummary = {
    id: number;
    title: string;
    description: string | null;
    lessons_total: number;
    lessons_done: number;
};

export type QuizSummary = {
    id: number;
    title: string;
    questions_count: number;
    best_score: number | null;
    passed: boolean;
    passing_score: number;
};

export type VocabularyItem = {
    text: string;
    phonetic: string | null;
    meaning: string;
    example: string | null;
    example_meaning: string | null;
    audio_url: string | null;
};

export type LessonBlock =
    | { id: number; type: 'text'; html: string }
    | { id: number; type: 'image'; url: string; caption: string | null }
    | { id: number; type: 'video'; embed_url: string; caption: string | null }
    | {
          id: number;
          type: 'audio';
          url: string;
          title: string | null;
          transcript: string | null;
      }
    | {
          id: number;
          type: 'pdf';
          url: string;
          download_url: string;
          title: string;
      }
    | {
          id: number;
          type: 'vocabulary';
          title: string;
          items: VocabularyItem[];
      }
    | { id: number; type: 'quiz'; quiz: QuizSummary };

export type QuestionType =
    | 'multiple_choice'
    | 'fill_blank'
    | 'true_false'
    | 'matching'
    | 'listening';

export type QuestionOptions = {
    choices?: string[];
    audio_url?: string | null;
    left?: string[];
    right?: string[];
} | null;

export type Question = {
    id: number;
    type: QuestionType;
    prompt: string;
    options: QuestionOptions;
};

export type AnswerValue =
    | number
    | boolean
    | string
    | Record<string, string>
    | null;

export type BackLink = { label: string; href: string };
