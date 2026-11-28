<?php

namespace Tests\Feature;

use App\Models\TransactionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailTransactionImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_authenticated_user_can_view_email_import_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('transactions.email-import'));

        $response->assertStatus(200);
        $response->assertSee('Otomatisasi Transaksi dari Email');
        $response->assertSee('Smart Paste Email / Resi Bank');
    }

    public function test_user_can_parse_email_text_via_ajax(): void
    {
        $user = User::factory()->create();

        $content = "Pembayaran QRIS Berhasil!\nMerchant: Kopi Kenangan\nTotal Pembayaran: Rp 45.000\nTanggal: 12/10/2026";

        $response = $this->actingAs($user)->postJson(route('transactions.email-import.parse'), [
            'content' => $content,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'type' => 'expense',
            'amount' => 45000,
            'payment_method' => 'qris',
        ]);
    }

    public function test_user_can_store_parsed_transaction(): void
    {
        $user = User::factory()->create();
        $category = TransactionCategory::where('type', 'expense')->first();

        $response = $this->actingAs($user)->post(route('transactions.email-import.store'), [
            'category_id' => $category->id,
            'type' => 'expense',
            'amount' => 45000,
            'date' => '2026-10-12',
            'description' => 'Kopi Kenangan (QRIS)',
            'payment_method' => 'qris',
            'reference_id' => 'REF123456',
            'source' => 'email_paste',
        ]);

        $response->assertRedirect(route('transactions.email-import'));

        $this->assertDatabaseHas('transactions', [
            'description' => 'Kopi Kenangan (QRIS)',
            'amount' => 45000,
            'source' => 'email_paste',
            'email_reference_id' => 'REF123456',
        ]);
    }

    public function test_rest_api_can_parse_and_import_email(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $parseResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/transactions/parse-email', [
                'content' => "M-Transfer Berhasil\nTransfer Masuk: Gaji\nJumlah: Rp 5.000.000,00\nTanggal: 12/10/2026",
            ]);

        $parseResponse->assertStatus(200);
        $parseResponse->assertJsonPath('data.type', 'income');
        $parseResponse->assertJsonPath('data.amount', 5000000);

        $catId = $parseResponse->json('data.category_id') ?? TransactionCategory::first()->id;

        $importResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/transactions/import-email', [
                'category_id' => $catId,
                'type' => 'income',
                'amount' => 5000000,
                'date' => '2026-10-12',
                'description' => 'Gaji Masuk',
                'payment_method' => 'bank_transfer',
            ]);

        $importResponse->assertStatus(201);
        $importResponse->assertJsonPath('success', true);
    }
}
