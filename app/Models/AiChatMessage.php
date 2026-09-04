<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiChatMessage extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'session_id',
        'role',
        'text',
        'visualization',
        'cube_query',
        'data',
        'error',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cube_query' => 'array',
            'data' => 'array',
            'error' => 'boolean',
        ];
    }
}
