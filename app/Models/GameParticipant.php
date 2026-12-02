<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameParticipant extends Model
{
    protected $fillable = ['game_room_id', 'user_id', 'display_name', 'avatar', 'session_token', 'score', 'joined_at', 'last_seen_at', 'fullscreen_exit_count', 'is_disqualified', 'disqualified_at', 'exam_started_at', 'exam_current_index', 'exam_submitted_at', 'attempt_number'];
    protected function casts(): array { return ['joined_at' => 'datetime', 'last_seen_at' => 'datetime', 'disqualified_at' => 'datetime', 'is_disqualified' => 'boolean', 'fullscreen_exit_count' => 'integer', 'exam_started_at' => 'datetime', 'exam_current_index' => 'integer', 'exam_submitted_at' => 'datetime', 'attempt_number' => 'integer']; }
    public function room(): BelongsTo { return $this->belongsTo(GameRoom::class, 'game_room_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function answers(): HasMany { return $this->hasMany(GameAnswer::class); }
}
