<?php

namespace App\Database\Migrations;

use App\Services\BankNumberCrypt;
use CodeIgniter\Database\Migration;

class EncryptBankAccountNumbers extends Migration
{
    public function up()
    {
        // Ciphertext (prefixed + base64) needs more room than plain digits.
        $this->forge->modifyColumn('bank_accounts', [
            'account_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 512,
                'null'       => false,
            ],
        ]);

        $crypt = new BankNumberCrypt();
        $rows  = $this->db->table('bank_accounts')->get()->getResultArray();

        foreach ($rows as $row) {
            $number = (string) ($row['account_number'] ?? '');
            if ($number === '' || $crypt->isEncrypted($number)) {
                continue;
            }

            $this->db->table('bank_accounts')
                ->where('id', $row['id'])
                ->update(['account_number' => $crypt->encrypt($number)]);
        }
    }

    public function down()
    {
        $crypt = new BankNumberCrypt();
        $rows  = $this->db->table('bank_accounts')->get()->getResultArray();

        foreach ($rows as $row) {
            $number = (string) ($row['account_number'] ?? '');
            if (! $crypt->isEncrypted($number)) {
                continue;
            }

            $this->db->table('bank_accounts')
                ->where('id', $row['id'])
                ->update(['account_number' => $crypt->decrypt($number)]);
        }

        $this->forge->modifyColumn('bank_accounts', [
            'account_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'null'       => false,
            ],
        ]);
    }
}
