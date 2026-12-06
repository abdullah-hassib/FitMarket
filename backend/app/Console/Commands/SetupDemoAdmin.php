<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Symfony\Component\Console\Exception\RuntimeException;

class SetupDemoAdmin extends Command
{
    protected $signature = 'fitmarket:demo-admin';

    protected $description = 'Create or reset the reserved local finance-admin demo account';

    private const USERNAME = 'finance-admin';
    private const EMAIL = 'admin@fitmarket.test';
    private const NAME = 'Demo Admin';

    public function handle(): int
    {
        if (!app()->environment('local', 'testing') || !$this->isDemoDatabase(DB::connection())) {
            $this->error('Demo admin setup is restricted to the local FitMarket development or test database.');

            return self::FAILURE;
        }

        if (!$this->input->isInteractive()) {
            $this->error('Run this command in an interactive terminal for the hidden password prompt.');

            return self::FAILURE;
        }

        try {
            $password = $this->secret('Choose a fictional demo password', false);
            if (!is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
                $this->error('Enter at least 12 characters, up to 72 bytes, with no null bytes.');

                return self::FAILURE;
            }

            if ($password !== $this->secret('Repeat the fictional demo password', false)) {
                $this->error('The passwords did not match.');

                return self::FAILURE;
            }
        } catch (RuntimeException) {
            $this->error('Hidden password input is unavailable in this terminal. Open an interactive PowerShell terminal.');

            return self::FAILURE;
        }

        try {
            $created = DB::transaction(function () use ($password): bool {
                $user = User::query()->where('username', self::USERNAME)->lockForUpdate()->first();
                if ($user && ($user->role !== 'admin' || $user->email !== self::EMAIL || $user->name !== self::NAME)) {
                    throw new LogicException('The reserved username belongs to another account. No changes were made.');
                }

                $created = $user === null;
                $user ??= new User([
                    'username' => self::USERNAME,
                    'name' => self::NAME,
                    'email' => self::EMAIL,
                    'role' => 'admin',
                ]);
                $user->password = Hash::make($password);
                $user->save();

                if (!Auth::guard('web')->validate(['username' => self::USERNAME, 'password' => $password])) {
                    throw new LogicException('Laravel could not verify the new credentials. No changes were made.');
                }

                return $created;
            });
        } catch (QueryException) {
            $this->error('Demo admin setup failed in the database. Check migrations and whether the reserved demo email is already in use.');

            return self::FAILURE;
        } catch (LogicException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(($created ? 'Created' : 'Reset').' finance-admin. Laravel verified the credentials.');

        return self::SUCCESS;
    }

    private function isDemoDatabase(Connection $connection): bool
    {
        $database = $connection->getDatabaseName();
        if ($connection->getDriverName() === 'sqlite') {
            return app()->environment('testing') && $database === ':memory:';
        }

        return $connection->getDriverName() === 'mysql'
            && in_array($connection->getConfig('host'), ['127.0.0.1', 'localhost', '::1'], true)
            && empty($connection->getConfig('unix_socket'))
            && ($database === 'fitmarket_dev' || $database === 'fitmarket_test'
                || preg_match('/\Afitmarket_memberships_test_[a-z0-9_]+\z/', $database) === 1);
    }
}
