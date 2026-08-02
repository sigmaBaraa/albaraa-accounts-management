<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiInputTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_gemini_key_returns_clear_message_without_saving(): void
    {
        $this->actingAs(User::factory()->create());
        config([
            'services.groq.key' => null,
            'services.gemini.key' => null,
        ]);

        $this->post(route('smart-input.preview'), [
            'source_text' => 'استلمت من أخي 500 ألف',
        ])->assertRedirect(route('smart-input.index'))
            ->assertSessionHas('ai_message');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_valid_ai_preview_does_not_save_until_confirmed(): void
    {
        $this->actingAs(User::factory()->create());
        config([
            'services.groq.key' => null,
            'services.gemini.key' => 'test-key',
        ]);

        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'transactions' => [
                                    [
                                        'kind' => 'receipt',
                                        'description' => 'استلام من الأخ',
                                        'amount' => 500000,
                                        'occurred_at' => '2026-07-31T10:00',
                                        'ai_confidence' => 90,
                                    ],
                                    [
                                        'kind' => 'expense',
                                        'description' => 'حق الكهربائي',
                                        'amount' => 100000,
                                        'paid_by' => 'father',
                                        'funding_source' => 'personal',
                                        'occurred_at' => '2026-07-31T11:00',
                                        'ai_confidence' => 80,
                                    ],
                                    [
                                        'kind' => 'expense',
                                        'description' => 'الإجمالي',
                                        'amount' => 600000,
                                        'paid_by' => 'user',
                                        'funding_source' => 'project',
                                        'occurred_at' => '2026-07-31T12:00',
                                        'ai_confidence' => 30,
                                    ],
                                ],
                            ], JSON_UNESCAPED_UNICODE),
                        ]],
                    ],
                ]],
            ]),
        ]);

        $this->post(route('smart-input.preview'), [
            'source_text' => 'استلمت من أخي 500 ألف وأبي دفع 100 ألف للكهربائي والإجمالي 600 ألف',
        ])->assertRedirect(route('smart-input.index'))
            ->assertSessionHas('ai_proposals');

        $this->assertDatabaseCount('transactions', 0);

        $this->post(route('smart-input.confirm'), [
            'selected' => [0, 1],
        ])->assertRedirect(route('transactions.index'));

        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseHas('transactions', [
            'description' => 'حق الكهربائي',
            'paid_by' => 'father',
            'funding_source' => 'project',
            'created_via' => 'ai',
        ]);
    }

    public function test_groq_ai_preview_uses_chat_completions_and_does_not_save_until_confirmed(): void
    {
        $this->actingAs(User::factory()->create());
        config([
            'services.groq.key' => 'groq-key',
            'services.groq.model' => 'openai/gpt-oss-20b',
            'services.groq.base_url' => 'https://api.groq.com/openai/v1',
            'services.gemini.key' => 'test-key',
        ]);

        Http::fake([
            'api.groq.com/openai/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'transactions' => [[
                                'kind' => 'expense',
                                'description' => 'دفعة كهربائي',
                                'amount' => 100000,
                                'paid_by' => 'user',
                                'funding_source' => 'personal',
                                'contract_id' => null,
                                'occurred_at' => '2026-08-03T10:00',
                                'notes' => null,
                                'ai_confidence' => 92,
                                'review_reason' => 'واضحة',
                                'amount_suggestions' => [],
                            ]],
                        ], JSON_UNESCAPED_UNICODE),
                    ],
                ]],
            ]),
        ]);

        $this->post(route('smart-input.preview'), [
            'source_text' => '100 الف كهربائي',
        ])->assertRedirect(route('smart-input.index'))
            ->assertSessionHas('ai_proposals');

        $proposal = session('ai_proposals')[0] ?? null;

        $this->assertNotNull($proposal);
        $this->assertSame('expense', $proposal['kind']);
        $this->assertSame('دفعة كهربائي', $proposal['description']);
        $this->assertSame(100000, $proposal['amount']);
        $this->assertSame('user', $proposal['paid_by']);
        $this->assertSame('personal', $proposal['funding_source']);
        $this->assertDatabaseCount('transactions', 0);

        Http::assertSent(fn ($request) => $request->url() === 'https://api.groq.com/openai/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer groq-key')
            && data_get($request->data(), 'response_format.type') === 'json_schema');
    }

    public function test_ai_preview_defaults_missing_occurred_at_to_current_time(): void
    {
        $this->actingAs(User::factory()->create());
        config([
            'services.groq.key' => null,
            'services.gemini.key' => 'test-key',
        ]);

        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'transactions' => [
                                    [
                                        'kind' => 'receipt',
                                        'description' => 'استلام من الأخ',
                                        'amount' => 500000,
                                        'paid_by' => null,
                                        'funding_source' => null,
                                        'occurred_at' => null,
                                        'ai_confidence' => 85,
                                    ],
                                ],
                            ], JSON_UNESCAPED_UNICODE),
                        ]],
                    ],
                ]],
            ]),
        ]);

        $this->post(route('smart-input.preview'), [
            'source_text' => 'استلمت من أخي 500 ألف',
        ])->assertRedirect(route('smart-input.index'))
            ->assertSessionHas('ai_proposals');

        $proposal = session('ai_proposals')[0] ?? null;

        $this->assertNotNull($proposal);
        $this->assertNotEmpty($proposal['occurred_at']);
        $this->assertSame(500000, $proposal['amount']);
    }

    public function test_ai_confirm_saves_inline_card_edits(): void
    {
        $this->actingAs(User::factory()->create());
        $contract = Contract::create([
            'name' => 'عقد الكهرباء',
            'contractor_name' => 'كهربائي',
            'total_amount' => 300000,
        ]);

        $this->withSession([
            'ai_proposals' => [
                [
                    'kind' => 'expense',
                    'description' => 'كهربائي',
                    'amount' => 100000,
                    'paid_by' => null,
                    'funding_source' => null,
                    'contract_id' => null,
                    'occurred_at' => '2026-08-01T23:35',
                    'created_via' => 'ai',
                    'source_text' => '100 الف كهربائي',
                    'ai_confidence' => 90,
                ],
            ],
        ])->post(route('smart-input.confirm'), [
            'selected' => [0],
            'proposals' => [
                0 => [
                    'kind' => 'expense',
                    'description' => 'دفعة كهربائي الدور الأرضي',
                    'amount' => 125000,
                    'paid_by' => 'user',
                    'funding_source' => 'personal',
                    'contract_id' => $contract->id,
                    'occurred_at' => '2026-08-01T22:10',
                    'notes' => 'تم تعديلها من كرت المعاينة',
                ],
            ],
        ])->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('transactions', [
            'kind' => 'expense',
            'description' => 'دفعة كهربائي الدور الأرضي',
            'amount' => 125000,
            'paid_by' => 'user',
            'funding_source' => 'personal',
            'contract_id' => $contract->id,
            'notes' => 'تم تعديلها من كرت المعاينة',
            'created_via' => 'ai',
        ]);
    }

    public function test_invalid_ai_json_fails_without_saving(): void
    {
        $this->actingAs(User::factory()->create());
        config([
            'services.groq.key' => null,
            'services.gemini.key' => 'test-key',
        ]);

        Http::fake(['*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => 'not json']]],
            ]],
        ])]);

        $this->post(route('smart-input.preview'), [
            'source_text' => 'أبي دفع 100 ألف',
        ])->assertSessionHas('ai_message');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_ai_preview_falls_back_to_local_parser_when_gemini_quota_fails(): void
    {
        $this->actingAs(User::factory()->create());
        config([
            'services.groq.key' => null,
            'services.gemini.key' => 'test-key',
        ]);

        Http::fake(['*' => Http::response([
            'error' => ['message' => 'quota exceeded'],
        ], 429)]);

        $this->post(route('smart-input.preview'), [
            'source_text' => '100 الف كهربائي',
        ])->assertRedirect(route('smart-input.index'))
            ->assertSessionHas('ai_proposals');

        $proposal = session('ai_proposals')[0] ?? null;

        $this->assertNotNull($proposal);
        $this->assertSame('expense', $proposal['kind']);
        $this->assertSame('كهربائي', $proposal['description']);
        $this->assertSame(100000, $proposal['amount']);
        $this->assertSame('user', $proposal['paid_by']);
        $this->assertSame('personal', $proposal['funding_source']);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_ai_confirm_rolls_back_when_one_operation_fails(): void
    {
        $this->actingAs(User::factory()->create());

        $this->withSession([
            'ai_proposals' => [
                [
                    'kind' => 'receipt',
                    'description' => 'استلام من الأخ',
                    'amount' => 100000,
                    'paid_by' => null,
                    'funding_source' => null,
                    'occurred_at' => '2026-07-31T10:00',
                    'created_via' => 'ai',
                    'source_text' => 'نص',
                    'ai_confidence' => 90,
                ],
                [
                    'kind' => 'reimbursement',
                    'description' => 'تعويض',
                    'amount' => 1000,
                    'paid_by' => null,
                    'funding_source' => null,
                    'occurred_at' => '2026-07-31T10:05',
                    'created_via' => 'ai',
                    'source_text' => 'نص',
                    'ai_confidence' => 90,
                ],
            ],
        ])->post(route('smart-input.confirm'), [
            'selected' => [0, 1],
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('transactions', 0);
    }
}
