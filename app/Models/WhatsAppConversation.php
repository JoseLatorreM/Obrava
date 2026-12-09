<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsAppConversation extends Model
{
    protected $table = 'whatsapp_conversations';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'phone',
        'chat_id',
        'contact_name',
        'company_id',
        'state',
        'context',
        'last_message_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'context' => 'array',
            'last_message_at' => 'datetime',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class, 'conversation_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function flow(): ?string
    {
        $flow = $this->contextData()['flow'] ?? null;

        return is_string($flow) ? $flow : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function contextData(): array
    {
        return is_array($this->context) ? $this->context : [];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function mergeContext(array $values): void
    {
        $this->context = array_merge($this->contextData(), $values);
        $this->save();
    }

    public function resetFlow(string $state = 'idle'): void
    {
        $discovery = $this->contextData()['discovery'] ?? null;

        $this->state = $state;
        // El flujo se reinicia; lo que la persona ya contó se conserva.
        $this->context = is_array($discovery) ? ['discovery' => $discovery] : [];
        $this->save();
    }
}
