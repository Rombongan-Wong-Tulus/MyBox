<?php

namespace App\Enums;

enum QrStatus: string
{
    case Unclaimed = 'UNCLAIMED';
    case Active = 'ACTIVE';
    case Revoked = 'REVOKED';
}
