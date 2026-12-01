<?php

namespace HoangPhamDev\SimpleAdminGenerator\Services;

interface LoginCaptcha
{
    public const ACTION = 'admin_login';

    public function tokenField(): ?string;

    public function verify(string $token): bool;
}
