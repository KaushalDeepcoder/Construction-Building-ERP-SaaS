# ERP Currency Architecture — Current State and Target Contract

## Current target evidence

- `Currency`, `CompanyCurrency`, and `CurrencyService` provide currency master/configuration and formatting.
- Company currency setup contains a default currency and per-currency exchange-rate fields.
- Purchase, order, expense, invoice, payment, cash, bank and budget models/controllers exist in varying stages; transaction exchange rates are present in several workflows.
- Controllers/services include fallback behavior such as `exchange_rate ?? 1.0` or rate lookup with a fallback of 1. This is unsafe for a non-base currency if configuration is missing. The default/base currency may legitimately use 1; foreign currency must have an explicit enabled rate or manually validated snapshot.
- A consistent transaction-level `base_currency_code` and `base_currency_amount` contract has not been established for all records. Do not assume reports can safely consolidate based on the current field inventory.

## Required invariant and direction

Define exchange rate as **base currency units per one transaction currency unit**. Then:

`base_currency_amount = transaction_amount × exchange_rate`

The default currency has rate 1. Foreign currency uses an explicit company rate, validated as positive and snapshotted on the transaction. Use sufficient decimal precision (at least 6 for rate and 4+ for monetary storage, subject to accounting requirements) and deterministic rounding at posting/display boundaries.

Each financial transaction must preserve:

- transaction currency ID/code and original amount;
- exchange-rate snapshot and rate direction;
- base currency ID/code at transaction time;
- base amount at transaction time;
- timestamps/status and source reference for posted financial effects.

Changing company default currency or current exchange rates must not rewrite historical records. Currency is enabled per company. Reject disabled currencies and missing/zero/negative rates. Do not infer conversion from a current rate for historical reports.

## Reporting rules

- Display transaction currency totals grouped by currency.
- Consolidated totals use each transaction's saved base amount and identify the base currency.
- Account balances and cash/bank balances remain separate per currency unless an explicit conversion transaction is posted.
- Site budgets store a budget currency and compare actuals after conversion to that currency or company base using saved transaction snapshots.
- Credit/debit notes inherit or explicitly define the source transaction currency and preserve conversion values.
- Centralize formatting via `CurrencyService`; views and JS should not insert symbols or convert money themselves.

## Migration/implementation approach

1. Field-map each financial model and legacy counterpart, identifying amount meaning and posting state.
2. Add nullable snapshot columns with backfill rules only where source data establishes currency/rate. Mark unknown history; do not fabricate rates.
3. Validate all new transactions against enabled currency configuration and persist snapshots inside transaction services.
4. Convert report aggregations to base amount plus original currency groups.
5. Add focused tests for rate direction, rounding, disabled currency, historical stability and mixed-currency grouping.

## Unresolved

Verify legacy base currency semantics and exact rounding per ledger/accounting path. Inspect whether current currency exchange rates are stored as base-per-unit consistently in all controllers and seeders. Until then the direction above is a target contract, not a claim about every existing record.
