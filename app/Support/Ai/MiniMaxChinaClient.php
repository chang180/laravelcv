<?php

namespace App\Support\Ai;

/**
 * The mainland China platform has its own accounts and keys.
 */
class MiniMaxChinaClient extends MiniMaxClient
{
    protected const URL = 'https://api.minimaxi.com/v1';
}
