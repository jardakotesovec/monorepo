<?php

namespace Urn;

/** The last digit of a URN in the namespace NBN, which shows typing mistakes. https://d-nb.info/1045320641/34 */
final class CheckDigit
{
    /** Every sign stands for a number. There is none for others. */
    private const array NUMBERS = [
        '0' => '1', '1' => '2', '2' => '3', '3' => '4', '4' => '5', '5' => '6', '6' => '7', '7' => '8', '8' => '9', '9' => '41',
        'a' => '18', 'b' => '14', 'c' => '19', 'd' => '15', 'e' => '16', 'f' => '21', 'g' => '22', 'h' => '23', 'i' => '24', 'j' => '25',
        'k' => '42', 'l' => '26', 'm' => '27', 'n' => '13', 'o' => '28', 'p' => '29', 'q' => '31', 'r' => '12', 's' => '32', 't' => '33',
        'u' => '11', 'v' => '34', 'w' => '35', 'x' => '36', 'y' => '37', 'z' => '38',
        '-' => '39', ':' => '17', '_' => '43', '/' => '45', '.' => '47', '+' => '49',
    ];

    /** Null if there is a sign in it that has no number. */
    public static function of(string $urn): ?string
    {
        $digits = '';

        foreach (str_split(strtolower($urn)) as $sign) {
            if (! isset(self::NUMBERS[$sign])) {
                return null;
            }

            $digits .= self::NUMBERS[$sign];
        }

        $sum = 0;

        foreach (str_split($digits) as $position => $digit) {
            $sum += (int) $digit * ($position + 1);
        }

        return substr((string) intdiv($sum, (int) substr($digits, -1)), -1);
    }
}
