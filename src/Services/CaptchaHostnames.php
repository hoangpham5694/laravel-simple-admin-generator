<?php

namespace HoangPhamDev\SimpleAdminGenerator\Services;

final class CaptchaHostnames
{
    /**
     * @return list<string>
     */
    public static function parse(mixed $value): array
    {
        $entries = is_string($value) ? explode(',', $value) : (array) $value;
        $hostnames = [];

        foreach ($entries as $entry) {
            if (is_string($entry) && trim($entry) !== '') {
                $hostnames[] = trim($entry);
            }
        }

        return $hostnames;
    }
}
