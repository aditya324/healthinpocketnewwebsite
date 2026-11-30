<?php

namespace App\Support;

class ChatLanguage
{
    public const ENGLISH = 'english';

    public const HINDI = 'hindi';

    public const HINGLISH = 'hinglish';

    /**
     * Words that mark Hindi written in Latin script. Matched as whole words so an
     * English question is left in English.
     *
     * @var list<string>
     */
    private const HINGLISH_MARKERS = [
        'kitna',
        'kitne',
        'kitni',
        'kya',
        'chahiye',
        'chahie',
        'mujhe',
        'batao',
        'bataiye',
        'btao',
        'kaise',
        'kahan',
        'konsa',
        'kaunsa',
        'apka',
        'aapke',
        'sasta',
        'mehnga',
        'dikhao',
        'hai',
        'hain',
        'mein',
        'mera',
        'mere',
    ];

    public function detect(string $message): string
    {
        if (preg_match('/\p{Devanagari}/u', $message) === 1) {
            return self::HINDI;
        }

        foreach (self::HINGLISH_MARKERS as $marker) {
            if (preg_match('/\b'.preg_quote($marker, '/').'\b/iu', $message) === 1) {
                return self::HINGLISH;
            }
        }

        return self::ENGLISH;
    }

    /**
     * Tells the model which language to write in, without letting it translate
     * the catalog itself.
     */
    public function instruction(string $language): string
    {
        return match ($language) {
            self::HINDI => 'The visitor wrote in Hindi. Reply entirely in Hindi using Devanagari. Keep service names, rupee prices, and markdown links exactly as they appear in the catalog.',
            self::HINGLISH => 'The visitor wrote in Hinglish. Reply in Hinglish, using Latin script the way the visitor wrote. Keep service names, rupee prices, and markdown links exactly as they appear in the catalog.',
            default => 'Reply in English. If the visitor writes in Hindi or Hinglish, match that language instead. Keep service names, rupee prices, and links as they appear in the catalog.',
        };
    }
}
