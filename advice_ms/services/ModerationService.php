<?php

/**
 * Automatic comment moderation & profanity filter (French + English + common obfuscations).
 */
class ModerationService
{
    private const BAD_WORDS = [
        // French profanity / insults / spam
        'merde', 'putain', 'pute', 'connard', 'connasse', 'conne', 'salope', 'salaud',
        'encule', 'enculer', 'fdp', 'ntm', 'ta gueule', 'ferme ta gueule', 'nique',
        'batard', 'bâtard', 'abruti', 'debile', 'débile', 'ordure', 'clochard',
        'bouffon', 'petasse', 'pétasse', 'crevard', 'fils de pute', 'bordel', 'couille',
        // English profanity / insults
        'fuck', 'fucking', 'shit', 'bitch', 'asshole', 'bastard', 'dick', 'cunt',
        'slut', 'whore', 'idiot', 'moron', 'stupid', 'dumbass', 'motherfucker',
        'bullshit', 'crap', 'loser', 'scam', 'fraud', 'spam',
        // Tunisian / Arabizi common insults
        'zebi', 'kahba', 'miboun', 'mnayek', 'nayek', 'tfouh', 'kelb', 'bhim', 'bagra',
    ];

    /**
     * Inspects comment text and returns ['flagged' => bool, 'matches' => string[], 'masked' => string].
     */
    public static function inspect($text)
    {
        $raw        = (string) $text;
        $normalized = self::normalize($raw);
        $matches    = [];

        foreach (self::BAD_WORDS as $word) {
            $wNorm = self::normalize($word);
            if ($wNorm === '') {
                continue;
            }
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($wNorm, '/') . '(?![\p{L}\p{N}])/u';
            if (preg_match($pattern, $normalized)) {
                $matches[] = $word;
            }
        }

        $matches = array_values(array_unique($matches));
        return [
            'flagged' => count($matches) > 0,
            'matches' => $matches,
            'masked'  => self::mask($raw),
        ];
    }

    /**
     * Masks bad words in the original text while preserving normal prose.
     */
    public static function mask($text)
    {
        $result = (string) $text;
        foreach (self::BAD_WORDS as $word) {
            $chars = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY);
            if (!$chars) {
                continue;
            }
            // Build flexible regex allowing optional spaces/leet variants between characters
            $parts = [];
            foreach ($chars as $ch) {
                $parts[] = self::charPattern($ch);
            }
            $regex = '/(?<![\p{L}\p{N}])(' . implode('[\s._*]*', $parts) . ')(?![\p{L}\p{N}])/iu';
            $result = preg_replace_callback($regex, function ($m) {
                $len = mb_strlen($m[1], 'UTF-8');
                if ($len <= 2) {
                    return str_repeat('*', $len);
                }
                return mb_substr($m[1], 0, 1, 'UTF-8') . str_repeat('*', $len - 1);
            }, $result);
        }
        return $result;
    }

    private static function charPattern($ch)
    {
        $map = [
            'a' => '[aàâä@4]',
            'e' => '[eéèêë3]',
            'i' => '[iîï1!]',
            'o' => '[oôö0]',
            'u' => '[uùûü]',
            's' => '[s$5]',
            'c' => '[cç]',
        ];
        $lower = mb_strtolower($ch, 'UTF-8');
        return $map[$lower] ?? preg_quote($ch, '/');
    }

    private static function normalize($text)
    {
        $lower = mb_strtolower((string) $text, 'UTF-8');
        $clean = strtr($lower, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', '@' => 'a', '4' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', '3' => 'e',
            'î' => 'i', 'ï' => 'i', '1' => 'i', '!' => 'i',
            'ô' => 'o', 'ö' => 'o', '0' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', '$' => 's', '5' => 's',
        ]);
        // Collapse symbol obfuscation inside words (e.g. f*u*c*k -> fuck)
        return preg_replace('/(?<=\p{L})[*._-]+(?=\p{L})/u', '', $clean);
    }
}
