<?php

namespace App\Enums;

enum BlockType: string
{
    case Text = 'text';
    case Image = 'image';
    case Video = 'video';
    case Audio = 'audio';
    case Vocabulary = 'vocabulary';
    case Pdf = 'pdf';
    case Quiz = 'quiz';
}
