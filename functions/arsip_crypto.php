<?php

final class ArsipAes128Cbc
{
    private const BLOCK_SIZE = 16;

    private const S_BOX = [
        99,124,119,123,242,107,111,197,48,1,103,43,254,215,171,118,
        202,130,201,125,250,89,71,240,173,212,162,175,156,164,114,192,
        183,253,147,38,54,63,247,204,52,165,229,241,113,216,49,21,
        4,199,35,195,24,150,5,154,7,18,128,226,235,39,178,117,
        9,131,44,26,27,110,90,160,82,59,214,179,41,227,47,132,
        83,209,0,237,32,252,177,91,106,203,190,57,74,76,88,207,
        208,239,170,251,67,77,51,133,69,249,2,127,80,60,159,168,
        81,163,64,143,146,157,56,245,188,182,218,33,16,255,243,210,
        205,12,19,236,95,151,68,23,196,167,126,61,100,93,25,115,
        96,129,79,220,34,42,144,136,70,238,184,20,222,94,11,219,
        224,50,58,10,73,6,36,92,194,211,172,98,145,149,228,121,
        231,200,55,109,141,213,78,169,108,86,244,234,101,122,174,8,
        186,120,37,46,28,166,180,198,232,221,116,31,75,189,139,138,
        112,62,181,102,72,3,246,14,97,53,87,185,134,193,29,158,
        225,248,152,17,105,217,142,148,155,30,135,233,206,85,40,223,
        140,161,137,13,191,230,66,104,65,153,45,15,176,84,187,22,
    ];

    private const RCON = [1, 2, 4, 8, 16, 32, 64, 128, 27, 54];

    public static function encrypt(string $plainContent, string $key): string|false
    {
        if (strlen($key) !== self::BLOCK_SIZE) {
            return false;
        }

        $roundKeys = self::expandKey(self::bytes($key));
        $iv = random_bytes(self::BLOCK_SIZE);
        $previous = self::bytes($iv);
        $plainContent = self::pad($plainContent);
        $encrypted = $iv;

        for ($offset = 0, $length = strlen($plainContent); $offset < $length; $offset += self::BLOCK_SIZE) {
            $block = self::bytes(substr($plainContent, $offset, self::BLOCK_SIZE));
            for ($i = 0; $i < self::BLOCK_SIZE; $i++) {
                $block[$i] ^= $previous[$i]; // langkah XOR mode CBC
            }

            $previous = self::encryptBlock($block, $roundKeys);
            $encrypted .= self::string($previous);
        }

        return $encrypted;
    }

    public static function decrypt(string $encryptedContent, string $key): string|false
    {
        if (strlen($key) !== self::BLOCK_SIZE || strlen($encryptedContent) <= self::BLOCK_SIZE) {
            return false;
        }

        $cipherLength = strlen($encryptedContent) - self::BLOCK_SIZE;
        if ($cipherLength % self::BLOCK_SIZE !== 0) {
            return false;
        }

        $roundKeys = self::expandKey(self::bytes($key));
        $previous = self::bytes(substr($encryptedContent, 0, self::BLOCK_SIZE));
        $plain = '';

        for ($offset = self::BLOCK_SIZE; $offset < strlen($encryptedContent); $offset += self::BLOCK_SIZE) {
            $cipherBlock = self::bytes(substr($encryptedContent, $offset, self::BLOCK_SIZE));
            $block = self::decryptBlock($cipherBlock, $roundKeys);
            for ($i = 0; $i < self::BLOCK_SIZE; $i++) {
                $block[$i] ^= $previous[$i]; // langkah XOR mode CBC
            }

            $plain .= self::string($block);
            $previous = $cipherBlock;
        }

        return self::unpad($plain);
    }

    private static function encryptBlock(array $state, array $roundKeys): array
    {
        self::addRoundKey($state, $roundKeys, 0);
        for ($round = 1; $round <= 9; $round++) {
            self::subBytes($state);
            self::shiftRows($state);
            self::mixColumns($state);
            self::addRoundKey($state, $roundKeys, $round);
        }
        self::subBytes($state);
        self::shiftRows($state);
        self::addRoundKey($state, $roundKeys, 10);
        return $state;
    }

    private static function decryptBlock(array $state, array $roundKeys): array
    {
        self::addRoundKey($state, $roundKeys, 10);
        for ($round = 9; $round >= 1; $round--) {
            self::inverseShiftRows($state);
            self::inverseSubBytes($state);
            self::addRoundKey($state, $roundKeys, $round);
            self::inverseMixColumns($state);
        }
        self::inverseShiftRows($state);
        self::inverseSubBytes($state);
        self::addRoundKey($state, $roundKeys, 0);
        return $state;
    }

    private static function expandKey(array $key): array
    {
        $expanded = $key;
        for ($word = 4; $word < 44; $word++) {
            $temp = array_slice($expanded, ($word - 1) * 4, 4);
            if ($word % 4 === 0) {
                $temp = [self::S_BOX[$temp[1]], self::S_BOX[$temp[2]], self::S_BOX[$temp[3]], self::S_BOX[$temp[0]]];
                $temp[0] ^= self::RCON[intdiv($word, 4) - 1];
            }
            for ($i = 0; $i < 4; $i++) {
                $expanded[] = $expanded[($word - 4) * 4 + $i] ^ $temp[$i];
            }
        }
        return $expanded;
    }

    private static function subBytes(array &$state): void
    {
        for ($i = 0; $i < self::BLOCK_SIZE; $i++) {
            $state[$i] = self::S_BOX[$state[$i]];
        }
    }

    private static function inverseSubBytes(array &$state): void
    {
        static $inverseSBox = null;
        $inverseSBox ??= array_flip(self::S_BOX);
        for ($i = 0; $i < self::BLOCK_SIZE; $i++) {
            $state[$i] = $inverseSBox[$state[$i]];
        }
    }

    private static function shiftRows(array &$state): void
    {
        $copy = $state;
        foreach ([[1, 5, 9, 13], [2, 6, 10, 14], [3, 7, 11, 15]] as $row => $positions) {
            $shift = $row + 1;
            for ($i = 0; $i < 4; $i++) {
                $state[$positions[$i]] = $copy[$positions[($i + $shift) % 4]];
            }
        }
    }

    private static function inverseShiftRows(array &$state): void
    {
        $copy = $state;
        foreach ([[1, 5, 9, 13], [2, 6, 10, 14], [3, 7, 11, 15]] as $row => $positions) {
            $shift = $row + 1;
            for ($i = 0; $i < 4; $i++) {
                $state[$positions[$i]] = $copy[$positions[($i - $shift + 4) % 4]];
            }
        }
    }

    private static function mixColumns(array &$state): void
    {
        for ($column = 0; $column < 4; $column++) {
            $i = $column * 4;
            [$a, $b, $c, $d] = array_slice($state, $i, 4);
            $state[$i] = self::multiply($a, 2) ^ self::multiply($b, 3) ^ $c ^ $d;
            $state[$i + 1] = $a ^ self::multiply($b, 2) ^ self::multiply($c, 3) ^ $d;
            $state[$i + 2] = $a ^ $b ^ self::multiply($c, 2) ^ self::multiply($d, 3);
            $state[$i + 3] = self::multiply($a, 3) ^ $b ^ $c ^ self::multiply($d, 2);
        }
    }

    private static function inverseMixColumns(array &$state): void
    {
        for ($column = 0; $column < 4; $column++) {
            $i = $column * 4;
            [$a, $b, $c, $d] = array_slice($state, $i, 4);
            $state[$i] = self::multiply($a, 14) ^ self::multiply($b, 11) ^ self::multiply($c, 13) ^ self::multiply($d, 9);
            $state[$i + 1] = self::multiply($a, 9) ^ self::multiply($b, 14) ^ self::multiply($c, 11) ^ self::multiply($d, 13);
            $state[$i + 2] = self::multiply($a, 13) ^ self::multiply($b, 9) ^ self::multiply($c, 14) ^ self::multiply($d, 11);
            $state[$i + 3] = self::multiply($a, 11) ^ self::multiply($b, 13) ^ self::multiply($c, 9) ^ self::multiply($d, 14);
        }
    }

    private static function addRoundKey(array &$state, array $roundKeys, int $round): void
    {
        $offset = $round * self::BLOCK_SIZE;
        for ($i = 0; $i < self::BLOCK_SIZE; $i++) {
            $state[$i] ^= $roundKeys[$offset + $i];
        }
    }

    private static function multiply(int $value, int $factor): int
    {
        $result = 0;
        while ($factor > 0) {
            if ($factor & 1) {
                $result ^= $value;
            }
            $value = (($value << 1) & 0xff) ^ (($value & 0x80) ? 0x1b : 0);
            $factor >>= 1;
        }
        return $result;
    }
    //pading
    private static function pad(string $content): string
    {
        $length = self::BLOCK_SIZE - (strlen($content) % self::BLOCK_SIZE);
        return $content . str_repeat(chr($length), $length);
    }

    private static function unpad(string $content): string|false
    {
        $length = strlen($content);
        if ($length === 0) {
            return false;
        }
        $padding = ord($content[$length - 1]);
        if ($padding < 1 || $padding > self::BLOCK_SIZE || substr($content, -$padding) !== str_repeat(chr($padding), $padding)) {
            return false;
        }
        return substr($content, 0, -$padding);
    }
    //ubah jd bytes
    private static function bytes(string $content): array
    {
        return array_values(unpack('C*', $content));
    }
    //ubah jd strinng
    private static function string(array $bytes): string
    {
        return pack('C*', ...$bytes);
    }
}

function arsip_encrypt_content($plainContent, $key)
{
    if (!is_string($plainContent) || !is_string($key)) {
        return false;
    }
    return ArsipAes128Cbc::encrypt($plainContent, $key);
}

function arsip_decrypt_content($encryptedContent, $key)
{
    if (!is_string($encryptedContent) || !is_string($key)) {
        return false;
    }
    return ArsipAes128Cbc::decrypt($encryptedContent, $key);
}
