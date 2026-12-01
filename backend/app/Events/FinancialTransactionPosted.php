<?php
namespace App\Events;
final class FinancialTransactionPosted
{
  public function __construct(public readonly array $transaction) {}
}
