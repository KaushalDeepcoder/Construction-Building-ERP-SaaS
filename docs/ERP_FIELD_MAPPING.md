# ERP Field Mapping (Database Schema vs Eloquent Models)

Total Tables Discovered: **83** | Total Models Discovered: **70** | Total Columns Discovered: **1068**

## Table: `accounting_entries`

- **Model(s):** AccountingEntry
- **Soft Deletes:** No
- **Unique Constraints:** `['credit_debit_note_id', 'line_code'], 'accounting_entries_note_line'`
- **Model `AccountingEntry`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `note()` -> `belongsTo(CreditDebitNote::class, 'credit_debit_note_id')`

| Column                   | DB Type                | Nullable | Default | FK / Index             | Fillable | Cast           |
| ------------------------ | ---------------------- | -------- | ------- | ---------------------- | -------- | -------------- |
| `id`                   | `bigIncrements`      | No       | -       | PK                     | No       | -              |
| `company_id`           | `unsignedBigInteger` | Yes      | -       | IDX                    | Yes      | -              |
| `credit_debit_note_id` | `unsignedBigInteger` | No       | -       | FK->credit_debit_notes | Yes      | -              |
| `line_code`            | `string(40)`         | No       | -       | -                      | Yes      | -              |
| `account_code`         | `string(40)`         | No       | -       | -                      | Yes      | -              |
| `debit`                | `decimal(14, 2)`     | No       | `0`   | -                      | Yes      | `'float'`    |
| `credit`               | `decimal(14, 2)`     | No       | `0`   | -                      | Yes      | `'float'`    |
| `narration`            | `text`               | Yes      | -       | -                      | Yes      | -              |
| `posted_at`            | `timestamp`          | Yes      | -       | -                      | Yes      | `'datetime'` |
| `created_at`           | `timestamp`          | Yes      | -       | -                      | No       | -              |
| `updated_at`           | `timestamp`          | Yes      | -       | -                      | No       | -              |

## Table: `aluminium_default_rate_settings`

- **Model(s):** AluminiumDefaultRateSetting
- **Soft Deletes:** No
- **Unique Constraints:** `'company_id'`
- **Model `AluminiumDefaultRateSetting`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`

| Column          | DB Type                | Nullable | Default   | FK / Index | Fillable | Cast        |
| --------------- | ---------------------- | -------- | --------- | ---------- | -------- | ----------- |
| `id`          | `bigIncrements`      | No       | -         | PK         | No       | -           |
| `company_id`  | `unsignedBigInteger` | Yes      | -         | IDX        | Yes      | -           |
| `currency`    | `string(10)`         | No       | `'SCR'` | -          | Yes      | -           |
| `vat_percent` | `decimal(8, 2)`      | No       | `15`    | -          | Yes      | `'float'` |
| `labour_rate` | `decimal(14, 2)`     | No       | `0`     | -          | Yes      | `'float'` |
| `created_at`  | `timestamp`          | Yes      | -         | -          | No       | -           |
| `updated_at`  | `timestamp`          | Yes      | -         | -          | No       | -           |

## Table: `aluminium_default_rates`

- **Model(s):** AluminiumDefaultRate
- **Soft Deletes:** No
- **Unique Constraints:** `['company_id', 'item_type']`
- **Indexes:** `['company_id', 'group_key', 'sort_order']`
- **Model `AluminiumDefaultRate`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`

| Column         | DB Type                | Nullable | Default | FK / Index | Fillable | Cast          |
| -------------- | ---------------------- | -------- | ------- | ---------- | -------- | ------------- |
| `id`         | `bigIncrements`      | No       | -       | PK         | No       | -             |
| `company_id` | `unsignedBigInteger` | Yes      | -       | IDX        | Yes      | -             |
| `group_key`  | `string(50)`         | No       | -       | IDX        | Yes      | -             |
| `group_name` | `string(100)`        | No       | -       | -          | Yes      | -             |
| `item_type`  | `string(100)`        | No       | -       | -          | Yes      | -             |
| `title`      | `string`             | No       | -       | -          | Yes      | -             |
| `unit`       | `string(50)`         | No       | -       | -          | Yes      | -             |
| `rate`       | `decimal(14, 2)`     | No       | `0`   | -          | Yes      | `'float'`   |
| `sort_order` | `unsignedInteger`    | No       | `0`   | -          | Yes      | `'integer'` |
| `created_at` | `timestamp`          | Yes      | -       | -          | No       | -             |
| `updated_at` | `timestamp`          | Yes      | -       | -          | No       | -             |

## Table: `aluminium_frame_templates`

- **Model(s):** AluminiumFrameTemplate
- **Soft Deletes:** No
- **Model `AluminiumFrameTemplate`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `profileSystem()` -> `belongsTo(AluminiumProfileSystem::class, 'profile_system_id')`

| Column                | DB Type                 | Nullable | Default      | FK / Index | Fillable | Cast          |
| --------------------- | ----------------------- | -------- | ------------ | ---------- | -------- | ------------- |
| `id`                | `bigIncrements`       | No       | -            | PK         | No       | -             |
| `company_id`        | `unsignedBigInteger`  | Yes      | -            | IDX        | Yes      | -             |
| `name`              | `string`              | No       | -            | -          | Yes      | -             |
| `category`          | `string(50)`          | No       | `'window'` | IDX        | Yes      | -             |
| `profile_system_id` | `uuid`                | Yes      | -            | IDX        | Yes      | -             |
| `width_mm`          | `decimal(12, 2)`      | No       | `1200`     | -          | Yes      | `'float'`   |
| `height_mm`         | `decimal(12, 2)`      | No       | `1500`     | -          | Yes      | `'float'`   |
| `sections`          | `unsignedTinyInteger` | No       | `1`        | -          | Yes      | `'integer'` |
| `frames`            | `json`                | Yes      | -            | -          | Yes      | `'array'`   |
| `is_system`         | `boolean`             | No       | `false`    | IDX        | Yes      | `'boolean'` |
| `is_active`         | `boolean`             | No       | `true`     | IDX        | Yes      | `'boolean'` |
| `created_at`        | `timestamp`           | Yes      | -            | -          | No       | -             |
| `updated_at`        | `timestamp`           | Yes      | -            | -          | No       | -             |

## Table: `aluminium_profile_parts`

- **Model(s):** AluminiumProfilePart
- **Soft Deletes:** No
- **Model `AluminiumProfilePart`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `system()` -> `belongsTo(AluminiumProfileSystem::class, 'profile_system_id')`

| Column                | DB Type                | Nullable | Default | FK / Index | Fillable | Cast          |
| --------------------- | ---------------------- | -------- | ------- | ---------- | -------- | ------------- |
| `id`                | `uuid`               | No       | -       | -          | Yes      | -             |
| `company_id`        | `unsignedBigInteger` | Yes      | -       | IDX        | Yes      | -             |
| `profile_system_id` | `uuid`               | No       | -       | IDX        | Yes      | -             |
| `title`             | `string`             | No       | -       | -          | Yes      | -             |
| `mat_type`          | `string(50)`         | No       | -       | -          | Yes      | -             |
| `profile_id`        | `uuid`               | No       | -       | -          | Yes      | -             |
| `profile_part_id`   | `uuid`               | No       | -       | -          | Yes      | -             |
| `float_a`           | `decimal(10, 2)`     | No       | `0`   | -          | Yes      | `'float'`   |
| `float_b`           | `decimal(10, 2)`     | No       | `0`   | -          | Yes      | `'float'`   |
| `float_c`           | `decimal(10, 2)`     | No       | `0`   | -          | Yes      | `'float'`   |
| `sort_order`        | `unsignedInteger`    | No       | `0`   | -          | Yes      | `'integer'` |
| `created_at`        | `timestamp`          | Yes      | -       | -          | No       | -             |
| `updated_at`        | `timestamp`          | Yes      | -       | -          | No       | -             |

## Table: `aluminium_profile_systems`

- **Model(s):** AluminiumProfileSystem
- **Soft Deletes:** No
- **Model `AluminiumProfileSystem`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `parts()` -> `hasMany(AluminiumProfilePart::class, 'profile_system_id')->orderBy('sort_order')->orderBy('title')`

| Column                  | DB Type                | Nullable | Default         | FK / Index | Fillable | Cast          |
| ----------------------- | ---------------------- | -------- | --------------- | ---------- | -------- | ------------- |
| `id`                  | `uuid`               | No       | -               | -          | Yes      | -             |
| `company_id`          | `unsignedBigInteger` | Yes      | -               | IDX        | Yes      | -             |
| `profile_system_name` | `string`             | No       | -               | -          | Yes      | -             |
| `material_type`       | `string(50)`         | No       | `'Aluminium'` | IDX        | Yes      | -             |
| `rail_type`           | `string(50)`         | Yes      | -               | -          | Yes      | -             |
| `padding_c`           | `decimal(10, 2)`     | No       | `0`           | -          | Yes      | `'float'`   |
| `padding_d`           | `decimal(10, 2)`     | No       | `0`           | -          | Yes      | `'float'`   |
| `padding_e`           | `decimal(10, 2)`     | No       | `0`           | -          | Yes      | `'float'`   |
| `padding_f`           | `decimal(10, 2)`     | No       | `0`           | -          | Yes      | `'float'`   |
| `padding_i`           | `decimal(10, 2)`     | No       | `0`           | -          | Yes      | `'float'`   |
| `is_active`           | `boolean`            | No       | `true`        | -          | Yes      | `'boolean'` |
| `created_at`          | `timestamp`          | Yes      | -               | -          | No       | -             |
| `updated_at`          | `timestamp`          | Yes      | -               | -          | No       | -             |

## Table: `bank_accounts`

- **Model(s):** BankAccount
- **Soft Deletes:** No
- **Unique Constraints:** `['company_id', 'account_number'], 'bank_accounts_company_number'`
- **Model `BankAccount`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `statements()` -> `hasMany(BankStatement::class)`

| Column                   | DB Type                | Nullable | Default    | FK / Index | Fillable | Cast          |
| ------------------------ | ---------------------- | -------- | ---------- | ---------- | -------- | ------------- |
| `id`                   | `bigIncrements`      | No       | -          | PK         | No       | -             |
| `company_id`           | `unsignedBigInteger` | Yes      | -          | IDX        | Yes      | -             |
| `account_name`         | `string`             | No       | -          | -          | Yes      | -             |
| `account_number`       | `string(60)`         | No       | -          | -          | Yes      | -             |
| `bank_name`            | `string`             | No       | -          | -          | Yes      | -             |
| `branch`               | `string`             | Yes      | -          | -          | Yes      | -             |
| `swift_code`           | `string(30)`         | Yes      | -          | -          | Yes      | -             |
| `branch_code`          | `string(30)`         | Yes      | -          | -          | Yes      | -             |
| `payment_type`         | `string(20)`         | No       | `'bank'` | -          | Yes      | -             |
| `opening_balance`      | `decimal(14, 2)`     | No       | `0`      | -          | Yes      | `'float'`   |
| `opening_balance_date` | `date`               | Yes      | -          | -          | Yes      | `'date'`    |
| `is_default`           | `boolean`            | No       | `false`  | -          | Yes      | `'boolean'` |
| `is_active`            | `boolean`            | No       | `true`   | -          | Yes      | `'boolean'` |
| `created_at`           | `timestamp`          | Yes      | -          | -          | No       | -             |
| `updated_at`           | `timestamp`          | Yes      | -          | -          | No       | -             |

## Table: `bank_statement_lines`

- **Model(s):** BankStatementLine
- **Soft Deletes:** No
- **Indexes:** `['source_type', 'source_id']`
- **Model `BankStatementLine`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `statement()` -> `belongsTo(BankStatement::class, 'bank_statement_id')`

| Column                | DB Type                | Nullable | Default   | FK / Index          | Fillable | Cast          |
| --------------------- | ---------------------- | -------- | --------- | ------------------- | -------- | ------------- |
| `id`                | `bigIncrements`      | No       | -         | PK                  | No       | -             |
| `company_id`        | `unsignedBigInteger` | Yes      | -         | IDX                 | Yes      | -             |
| `bank_statement_id` | `unsignedBigInteger` | No       | -         | FK->bank_statements | Yes      | -             |
| `txn_date`          | `date`               | No       | -         | -                   | Yes      | `'date'`    |
| `description`       | `string(500)`        | No       | -         | -                   | Yes      | -             |
| `reference`         | `string(100)`        | Yes      | -         | -                   | Yes      | -             |
| `debit`             | `decimal(14, 2)`     | No       | `0`     | -                   | Yes      | `'float'`   |
| `credit`            | `decimal(14, 2)`     | No       | `0`     | -                   | Yes      | `'float'`   |
| `source_type`       | `string(40)`         | Yes      | -         | -                   | Yes      | -             |
| `source_id`         | `unsignedBigInteger` | Yes      | -         | -                   | Yes      | -             |
| `is_service_charge` | `boolean`            | No       | `false` | -                   | Yes      | `'boolean'` |
| `sort_order`        | `unsignedInteger`    | No       | `0`     | -                   | Yes      | -             |
| `created_at`        | `timestamp`          | Yes      | -         | -                   | No       | -             |
| `updated_at`        | `timestamp`          | Yes      | -         | -                   | No       | -             |

## Table: `bank_statements`

- **Model(s):** BankStatement
- **Soft Deletes:** No
- **Unique Constraints:** `['company_id', 'number'], 'bank_statements_company_number'`
- **Indexes:** `['bank_account_id', 'period_to']`
- **Model `BankStatement`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `bankAccount()` -> `belongsTo(BankAccount::class)`; `lines()` -> `hasMany(BankStatementLine::class)->orderBy('txn_date')->orderBy('sort_order')->orderBy('id')`

| Column              | DB Type                | Nullable | Default     | FK / Index        | Fillable | Cast           |
| ------------------- | ---------------------- | -------- | ----------- | ----------------- | -------- | -------------- |
| `id`              | `bigIncrements`      | No       | -           | PK                | No       | -              |
| `company_id`      | `unsignedBigInteger` | Yes      | -           | IDX               | Yes      | -              |
| `bank_account_id` | `unsignedBigInteger` | No       | -           | FK->bank_accounts | Yes      | -              |
| `number`          | `string(40)`         | No       | -           | -                 | Yes      | -              |
| `period_from`     | `date`               | No       | -           | -                 | Yes      | `'date'`     |
| `period_to`       | `date`               | No       | -           | -                 | Yes      | `'date'`     |
| `opening_balance` | `decimal(14, 2)`     | No       | `0`       | -                 | Yes      | `'float'`    |
| `total_credit`    | `decimal(14, 2)`     | No       | `0`       | -                 | Yes      | `'float'`    |
| `total_debit`     | `decimal(14, 2)`     | No       | `0`       | -                 | Yes      | `'float'`    |
| `closing_balance` | `decimal(14, 2)`     | No       | `0`       | -                 | Yes      | `'float'`    |
| `status`          | `string(20)`         | No       | `'draft'` | -                 | Yes      | -              |
| `reference`       | `string(100)`        | Yes      | -           | -                 | Yes      | -              |
| `notes`           | `text`               | Yes      | -           | -                 | Yes      | -              |
| `confirmed_by`    | `unsignedBigInteger` | Yes      | -           | FK->moderators    | Yes      | -              |
| `confirmed_at`    | `timestamp`          | Yes      | -           | -                 | Yes      | `'datetime'` |
| `created_at`      | `timestamp`          | Yes      | -           | -                 | No       | -              |
| `updated_at`      | `timestamp`          | Yes      | -           | -                 | No       | -              |

## Table: `cache`

- **Model(s):** *None (Pivot / Framework / System Table)*
- **Soft Deletes:** No

| Column         | DB Type        | Nullable | Default | FK / Index | Fillable | Cast |
| -------------- | -------------- | -------- | ------- | ---------- | -------- | ---- |
| `key`        | `string`     | No       | -       | -          | -        | -    |
| `value`      | `mediumText` | No       | -       | -          | -        | -    |
| `expiration` | `integer`    | No       | -       | -          | -        | -    |

## Table: `cache_locks`

- **Model(s):** *None (Pivot / Framework / System Table)*
- **Soft Deletes:** No

| Column         | DB Type     | Nullable | Default | FK / Index | Fillable | Cast |
| -------------- | ----------- | -------- | ------- | ---------- | -------- | ---- |
| `key`        | `string`  | No       | -       | -          | -        | -    |
| `owner`      | `string`  | No       | -       | -          | -        | -    |
| `expiration` | `integer` | No       | -       | -          | -        | -    |

## Table: `cash_in_hand_transactions`

- **Model(s):** CashInHandTransaction
- **Soft Deletes:** No
- **Indexes:** `['cash_in_hand_id', 'transaction_date']`
- **Model `CashInHandTransaction`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `cashInHand()` -> `belongsTo(CashInHand::class)`; `bankAccount()` -> `belongsTo(BankAccount::class)`; `payment()` -> `belongsTo(FinancePayment::class, 'finance_payment_id')`

| Column                 | DB Type                | Nullable | Default | FK / Index           | Fillable | Cast        |
| ---------------------- | ---------------------- | -------- | ------- | -------------------- | -------- | ----------- |
| `id`                 | `bigIncrements`      | No       | -       | PK                   | No       | -           |
| `company_id`         | `unsignedBigInteger` | Yes      | -       | IDX                  | Yes      | -           |
| `cash_in_hand_id`    | `unsignedBigInteger` | No       | -       | FK->cash_in_hands    | Yes      | -           |
| `type`               | `string(10)`         | No       | -       | -                    | Yes      | -           |
| `amount`             | `decimal(14, 2)`     | No       | -       | -                    | Yes      | `'float'` |
| `balance_after`      | `decimal(14, 2)`     | No       | `0`   | -                    | Yes      | `'float'` |
| `transaction_date`   | `date`               | No       | -       | -                    | Yes      | `'date'`  |
| `bank_account_id`    | `unsignedBigInteger` | Yes      | -       | FK->bank_accounts    | Yes      | -           |
| `finance_payment_id` | `unsignedBigInteger` | Yes      | -       | FK->finance_payments | Yes      | -           |
| `description`        | `string`             | Yes      | -       | -                    | Yes      | -           |
| `created_by`         | `unsignedBigInteger` | Yes      | -       | FK->moderators       | Yes      | -           |
| `created_at`         | `timestamp`          | Yes      | -       | -                    | No       | -           |
| `updated_at`         | `timestamp`          | Yes      | -       | -                    | No       | -           |

## Table: `cash_in_hands`

- **Model(s):** CashInHand
- **Soft Deletes:** No
- **Unique Constraints:** `['company_id', 'moderator_id'], 'cash_in_hands_company_employee'`, `['company_id', 'moderator_id', 'site_id'], 'cash_in_hands_company_employee_site'`
- **Model `CashInHand`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `employee()` -> `belongsTo(Moderator::class, 'moderator_id')`; `site()` -> `belongsTo(Site::class)`; `transactions()` -> `hasMany(CashInHandTransaction::class)->orderBy('transaction_date')->orderBy('id')`

| Column              | DB Type                | Nullable | Default  | FK / Index     | Fillable | Cast          |
| ------------------- | ---------------------- | -------- | -------- | -------------- | -------- | ------------- |
| `id`              | `bigIncrements`      | No       | -        | PK             | No       | -             |
| `company_id`      | `unsignedBigInteger` | Yes      | -        | IDX            | Yes      | -             |
| `moderator_id`    | `unsignedBigInteger` | No       | -        | FK->moderators | Yes      | -             |
| `current_balance` | `decimal(14, 2)`     | No       | `0`    | -              | Yes      | `'float'`   |
| `is_active`       | `boolean`            | No       | `true` | -              | Yes      | `'boolean'` |
| `notes`           | `text`               | Yes      | -        | -              | Yes      | -             |
| `created_by`      | `unsignedBigInteger` | Yes      | -        | FK->moderators | Yes      | -             |
| `created_at`      | `timestamp`          | Yes      | -        | -              | No       | -             |
| `updated_at`      | `timestamp`          | Yes      | -        | -              | No       | -             |
| `site_id`         | `unsignedBigInteger` | Yes      | -        | FK->sites      | Yes      | -             |

## Table: `categories`

- **Model(s):** Category
- **Soft Deletes:** No
- **Model `Category`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`

| Column         | DB Type           | Nullable | Default  | FK / Index | Fillable | Cast          |
| -------------- | ----------------- | -------- | -------- | ---------- | -------- | ------------- |
| `id`         | `bigIncrements` | No       | -        | PK         | No       | -             |
| `name`       | `string`        | No       | -        | -          | Yes      | -             |
| `status`     | `boolean`       | No       | `true` | -          | Yes      | `'boolean'` |
| `created_at` | `timestamp`     | Yes      | -        | -          | No       | -             |
| `updated_at` | `timestamp`     | Yes      | -        | -          | No       | -             |

## Table: `companies`

- **Model(s):** Company
- **Soft Deletes:** No
- **Model `Company`:** `BelongsToCompany`: False | `SoftDeletes`: True | `$guarded`: `None`
  - **Relationships:** `moderators()` -> `hasMany(Moderator::class)`
- **In `$fillable` but NOT in parsed DB columns:** `address`, `email`, `is_default`, `logo`, `name`, `phone`, `slug`, `status`

| Column                  | DB Type           | Nullable | Default   | FK / Index | Fillable | Cast          |
| ----------------------- | ----------------- | -------- | --------- | ---------- | -------- | ------------- |
| `tagline`             | `string`        | Yes      | -         | -          | Yes      | -             |
| `header_text`         | `string`        | Yes      | -         | -          | Yes      | -             |
| `tin_number`          | `string(50)`    | Yes      | -         | -          | Yes      | -             |
| `bank_name`           | `string`        | Yes      | -         | -          | Yes      | -             |
| `account_number`      | `string(100)`   | Yes      | -         | -          | Yes      | -             |
| `quotation_api_sites` | `boolean`       | No       | `false` | IDX        | Yes      | `'boolean'` |
| `vat_number`          | `string(50)`    | Yes      | -         | -          | Yes      | -             |
| `bank_account_name`   | `string`        | Yes      | -         | -          | Yes      | -             |
| `bank_branch`         | `string`        | Yes      | -         | -          | Yes      | -             |
| `website`             | `string`        | Yes      | -         | -          | Yes      | -             |
| `vat_percent`         | `decimal(8, 2)` | No       | `15`    | -          | Yes      | `'float'`   |

## Table: `company_assets`

- **Model(s):** CompanyAsset
- **Soft Deletes:** No
- **Model `CompanyAsset`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `assignee()` -> `belongsTo(Moderator::class, 'assigned_to')`; `site()` -> `belongsTo(Site::class)`; `bankAccount()` -> `belongsTo(BankAccount::class)`; `supplier()` -> `belongsTo(Supplier::class)`

| Column                       | DB Type                | Nullable | Default      | FK / Index          | Fillable | Cast        |
| ---------------------------- | ---------------------- | -------- | ------------ | ------------------- | -------- | ----------- |
| `id`                       | `bigIncrements`      | No       | -            | PK                  | No       | -           |
| `company_id`               | `unsignedBigInteger` | Yes      | -            | IDX                 | Yes      | -           |
| `asset_code`               | `string(40)`         | Yes      | -            | -                   | Yes      | -           |
| `name`                     | `string`             | No       | -            | -                   | Yes      | -           |
| `category`                 | `string(80)`         | Yes      | -            | -                   | Yes      | -           |
| `purchase_date`            | `date`               | Yes      | -            | -                   | Yes      | `'date'`  |
| `purchase_value`           | `decimal(14, 2)`     | No       | `0`        | -                   | Yes      | `'float'` |
| `current_value`            | `decimal(14, 2)`     | No       | `0`        | -                   | Yes      | `'float'` |
| `assigned_to`              | `unsignedBigInteger` | Yes      | -            | FK->moderators      | Yes      | -           |
| `site_id`                  | `unsignedBigInteger` | Yes      | -            | FK->sites           | Yes      | -           |
| `status`                   | `string(20)`         | No       | `'active'` | -                   | Yes      | -           |
| `notes`                    | `text`               | Yes      | -            | -                   | Yes      | -           |
| `created_at`               | `timestamp`          | Yes      | -            | -                   | No       | -           |
| `updated_at`               | `timestamp`          | Yes      | -            | -                   | No       | -           |
| `disposed_at`              | `date`               | Yes      | -            | -                   | Yes      | `'date'`  |
| `book_value_at_disposal`   | `decimal(14, 2)`     | No       | `0`        | -                   | Yes      | `'float'` |
| `disposal_proceeds`        | `decimal(14, 2)`     | No       | `0`        | -                   | Yes      | `'float'` |
| `funding_method`           | `string(20)`         | Yes      | -            | -                   | Yes      | -           |
| `bank_account_id`          | `unsignedBigInteger` | Yes      | -            | FK->bank_accounts   | Yes      | -           |
| `supplier_id`              | `unsignedBigInteger` | Yes      | -            | FK->suppliers       | Yes      | -           |
| `funded_at`                | `date`               | Yes      | -            | -                   | Yes      | `'date'`  |
| `funding_journal_entry_id` | `unsignedBigInteger` | Yes      | -            | FK->journal_entries | Yes      | -           |
| `depreciation_method`      | `string(20)`         | No       | `'none'`   | -                   | Yes      | -           |
| `useful_life_months`       | `unsignedInteger`    | Yes      | -            | -                   | Yes      | -           |
| `residual_value`           | `decimal(14, 2)`     | No       | `0`        | -                   | Yes      | `'float'` |
| `depreciation_start_date`  | `date`               | Yes      | -            | -                   | Yes      | `'date'`  |
| `last_depreciated_on`      | `date`               | Yes      | -            | -                   | Yes      | `'date'`  |
| `accumulated_depreciation` | `decimal(14, 2)`     | No       | `0`        | -                   | Yes      | `'float'` |

## Table: `credit_debit_note_audits`

- **Model(s):** CreditDebitNoteAudit
- **Soft Deletes:** No
- **Model `CreditDebitNoteAudit`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `note()` -> `belongsTo(CreditDebitNote::class, 'credit_debit_note_id')`; `actor()` -> `belongsTo(Moderator::class, 'actor_id')`

| Column                   | DB Type                | Nullable | Default | FK / Index             | Fillable | Cast        |
| ------------------------ | ---------------------- | -------- | ------- | ---------------------- | -------- | ----------- |
| `id`                   | `bigIncrements`      | No       | -       | PK                     | No       | -           |
| `company_id`           | `unsignedBigInteger` | Yes      | -       | IDX                    | Yes      | -           |
| `credit_debit_note_id` | `unsignedBigInteger` | No       | -       | FK->credit_debit_notes | Yes      | -           |
| `action`               | `string(40)`         | No       | -       | -                      | Yes      | -           |
| `from_status`          | `string(30)`         | Yes      | -       | -                      | Yes      | -           |
| `to_status`            | `string(30)`         | Yes      | -       | -                      | Yes      | -           |
| `actor_id`             | `unsignedBigInteger` | Yes      | -       | FK->moderators         | Yes      | -           |
| `meta`                 | `json`               | Yes      | -       | -                      | Yes      | `'array'` |
| `created_at`           | `timestamp`          | Yes      | -       | -                      | No       | -           |
| `updated_at`           | `timestamp`          | Yes      | -       | -                      | No       | -           |

## Table: `credit_debit_note_items`

- **Model(s):** CreditDebitNoteItem
- **Soft Deletes:** No
- **Indexes:** `['credit_debit_note_id', 'sort_order']`, `['source_item_type', 'source_item_id']`
- **Model `CreditDebitNoteItem`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `note()` -> `belongsTo(CreditDebitNote::class, 'credit_debit_note_id')`; `product()` -> `belongsTo(Product::class)`

| Column                   | DB Type                | Nullable | Default    | FK / Index             | Fillable | Cast                                     |
| ------------------------ | ---------------------- | -------- | ---------- | ---------------------- | -------- | ---------------------------------------- |
| `id`                   | `bigIncrements`      | No       | -          | PK                     | No       | -                                        |
| `company_id`           | `unsignedBigInteger` | Yes      | -          | IDX                    | Yes      | -                                        |
| `credit_debit_note_id` | `unsignedBigInteger` | No       | -          | FK->credit_debit_notes | Yes      | -                                        |
| `product_id`           | `unsignedBigInteger` | Yes      | -          | FK->products           | Yes      | -                                        |
| `source_item_type`     | `string(40)`         | Yes      | -          | -                      | Yes      | -                                        |
| `source_item_id`       | `unsignedBigInteger` | Yes      | -          | -                      | Yes      | -                                        |
| `sort_order`           | `unsignedInteger`    | No       | `0`      | -                      | Yes      | -                                        |
| `description`          | `text`               | No       | -          | -                      | Yes      | -                                        |
| `original_quantity`    | `decimal(12, 2)`     | No       | `0`      | -                      | Yes      | `'float'`                              |
| `quantity`             | `decimal(12, 2)`     | No       | `0`      | -                      | Yes      | `'float'`                              |
| `unit_price`           | `decimal(14, 2)`     | No       | `0`      | -                      | Yes      | `'float'`                              |
| `discount`             | `decimal(14, 2)`     | No       | `0`      | -                      | Yes      | `'float'`                              |
| `vat_percent`          | `decimal(8, 2)`      | No       | `0`      | -                      | Yes      | `'float'`                              |
| `width`                | `decimal(12, 2)`     | Yes      | -          | -                      | Yes      | `'float'`                              |
| `height`               | `decimal(12, 2)`     | Yes      | -          | -                      | Yes      | `'float'`                              |
| `line_subtotal`        | `decimal(14, 2)`     | No       | `0`      | -                      | Yes      | `'float'`                              |
| `taxable_amount`       | `decimal(14, 2)`     | No       | `0`      | -                      | Yes      | `'float'`                              |
| `vat_amount`           | `decimal(14, 2)`     | No       | `0`      | -                      | Yes      | `'float'`                              |
| `line_total`           | `decimal(14, 2)`     | No       | `0`      | -                      | Yes      | `'float'`                              |
| `affects_stock`        | `boolean`            | No       | `false`  | -                      | Yes      | `'boolean'`                            |
| `stock_condition`      | `string(20)`         | No       | `'good'` | -                      | Yes      | `CreditDebitStockConditionEnum::class` |
| `batch_or_lot`         | `string`             | Yes      | -          | -                      | Yes      | -                                        |
| `warehouse_location`   | `string(40)`         | Yes      | -          | -                      | Yes      | -                                        |
| `created_at`           | `timestamp`          | Yes      | -          | -                      | No       | -                                        |
| `updated_at`           | `timestamp`          | Yes      | -          | -                      | No       | -                                        |

## Table: `credit_debit_notes`

- **Model(s):** CreditDebitNote
- **Soft Deletes:** No
- **Unique Constraints:** `['company_id', 'document_number'], 'credit_debit_notes_company_number'`, `'client_token'`, `'idempotency_key'`
- **Indexes:** `['note_kind', 'status', 'note_date']`, `['quotation_id', 'status']`, `['product_purchase_id', 'status']`
- **Explicit Foreign Keys:** `reversal_of_id -> credit_debit_notes.id`, `reversed_by_note_id -> credit_debit_notes.id`
- **Model `CreditDebitNote`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `items()` -> `hasMany(CreditDebitNoteItem::class)->orderBy('sort_order')->orderBy('id')`; `audits()` -> `hasMany(CreditDebitNoteAudit::class)->orderBy('id')`; `ledgerEntries()` -> `hasMany(PartyLedgerEntry::class)`; `accountingEntries()` -> `hasMany(AccountingEntry::class)`; `customer()` -> `belongsTo(Customer::class)`; `supplier()` -> `belongsTo(Supplier::class)`; `quotation()` -> `belongsTo(Quotation::class)`; `salesInvoice()` -> `belongsTo(SalesInvoice::class)`; `productPurchase()` -> `belongsTo(ProductPurchase::class)`; `bankAccount()` -> `belongsTo(BankAccount::class)`; `reversalOf()` -> `belongsTo(self::class, 'reversal_of_id')`; `creator()` -> `belongsTo(Moderator::class, 'created_by')`

| Column                        | DB Type                | Nullable | Default       | FK / Index            | Fillable | Cast                                      |
| ----------------------------- | ---------------------- | -------- | ------------- | --------------------- | -------- | ----------------------------------------- |
| `id`                        | `bigIncrements`      | No       | -             | PK                    | No       | -                                         |
| `company_id`                | `unsignedBigInteger` | Yes      | -             | IDX                   | Yes      | -                                         |
| `note_kind`                 | `string(20)`         | No       | -             | -                     | Yes      | `CreditDebitNoteKindEnum::class`        |
| `transaction_type`          | `string(40)`         | No       | -             | -                     | Yes      | `CreditDebitTransactionTypeEnum::class` |
| `document_number`           | `string`             | No       | -             | -                     | Yes      | -                                         |
| `financial_year`            | `string(12)`         | No       | -             | -                     | Yes      | -                                         |
| `note_date`                 | `date`               | No       | -             | -                     | Yes      | `'date'`                                |
| `customer_id`               | `unsignedBigInteger` | Yes      | -             | FK->customers         | Yes      | -                                         |
| `supplier_id`               | `unsignedBigInteger` | Yes      | -             | FK->suppliers         | Yes      | -                                         |
| `quotation_id`              | `unsignedBigInteger` | Yes      | -             | FK->quotations        | Yes      | -                                         |
| `product_purchase_id`       | `unsignedBigInteger` | Yes      | -             | FK->product_purchases | Yes      | -                                         |
| `party_name`                | `string`             | No       | -             | -                     | Yes      | -                                         |
| `party_tax_number`          | `string`             | Yes      | -             | -                     | Yes      | -                                         |
| `company_name`              | `string`             | Yes      | -             | -                     | Yes      | -                                         |
| `company_address`           | `string`             | Yes      | -             | -                     | Yes      | -                                         |
| `company_phone`             | `string`             | Yes      | -             | -                     | Yes      | -                                         |
| `company_tin`               | `string`             | Yes      | -             | -                     | Yes      | -                                         |
| `reason_code`               | `string(40)`         | No       | -             | -                     | Yes      | `CreditDebitReasonEnum::class`          |
| `reason_notes`              | `text`               | No       | -             | -                     | Yes      | -                                         |
| `settlement_method`         | `string(40)`         | No       | -             | -                     | Yes      | `CreditDebitSettlementEnum::class`      |
| `status`                    | `string(30)`         | No       | `'pending'` | IDX                   | Yes      | `CreditDebitNoteStatusEnum::class`      |
| `stock_movement_confirmed`  | `boolean`            | No       | `false`     | -                     | Yes      | `'boolean'`                             |
| `stock_posted`              | `boolean`            | No       | `false`     | -                     | Yes      | `'boolean'`                             |
| `warehouse_location`        | `string(40)`         | No       | `'main'`    | -                     | Yes      | -                                         |
| `subtotal`                  | `decimal(14, 2)`     | No       | `0`         | -                     | Yes      | `'float'`                               |
| `total_discount`            | `decimal(14, 2)`     | No       | `0`         | -                     | Yes      | `'float'`                               |
| `total_tax`                 | `decimal(14, 2)`     | No       | `0`         | -                     | Yes      | `'float'`                               |
| `additional_charges`        | `decimal(14, 2)`     | No       | `0`         | -                     | Yes      | `'float'`                               |
| `additional_vat_percent`    | `decimal(8, 2)`      | No       | `0`         | -                     | Yes      | `'float'`                               |
| `additional_vat_amount`     | `decimal(14, 2)`     | No       | `0`         | -                     | Yes      | `'float'`                               |
| `adjustment_amount`         | `decimal(14, 2)`     | No       | `0`         | -                     | Yes      | `'float'`                               |
| `source_document_total`     | `decimal(14, 2)`     | No       | `0`         | -                     | Yes      | `'float'`                               |
| `source_outstanding_before` | `decimal(14, 2)`     | No       | `0`         | -                     | Yes      | `'float'`                               |
| `client_token`              | `string(64)`         | Yes      | -             | -                     | Yes      | -                                         |
| `idempotency_key`           | `string(80)`         | Yes      | -             | -                     | Yes      | -                                         |
| `is_reversal`               | `boolean`            | No       | `false`     | -                     | Yes      | `'boolean'`                             |
| `reversal_of_id`            | `unsignedBigInteger` | Yes      | -             | -                     | Yes      | -                                         |
| `reversed_by_note_id`       | `unsignedBigInteger` | Yes      | -             | -                     | Yes      | -                                         |
| `created_by`                | `unsignedBigInteger` | Yes      | -             | FK->moderators        | Yes      | -                                         |
| `submitted_by`              | `unsignedBigInteger` | Yes      | -             | FK->moderators        | Yes      | -                                         |
| `approved_by`               | `unsignedBigInteger` | Yes      | -             | FK->moderators        | Yes      | -                                         |
| `posted_by`                 | `unsignedBigInteger` | Yes      | -             | FK->moderators        | Yes      | -                                         |
| `rejected_by`               | `unsignedBigInteger` | Yes      | -             | FK->moderators        | Yes      | -                                         |
| `cancelled_by`              | `unsignedBigInteger` | Yes      | -             | FK->moderators        | Yes      | -                                         |
| `submitted_at`              | `timestamp`          | Yes      | -             | -                     | Yes      | `'datetime'`                            |
| `approved_at`               | `timestamp`          | Yes      | -             | -                     | Yes      | `'datetime'`                            |
| `posted_at`                 | `timestamp`          | Yes      | -             | -                     | Yes      | `'datetime'`                            |
| `rejected_at`               | `timestamp`          | Yes      | -             | -                     | Yes      | `'datetime'`                            |
| `cancelled_at`              | `timestamp`          | Yes      | -             | -                     | Yes      | `'datetime'`                            |
| `rejection_reason`          | `text`               | Yes      | -             | -                     | Yes      | -                                         |
| `created_at`                | `timestamp`          | Yes      | -             | -                     | No       | -                                         |
| `updated_at`                | `timestamp`          | Yes      | -             | -                     | No       | -                                         |
| `bank_account_id`           | `unsignedBigInteger` | Yes      | -             | FK->bank_accounts     | Yes      | -                                         |
| `sales_invoice_id`          | `unsignedBigInteger` | Yes      | -             | FK->sales_invoices    | Yes      | -                                         |

## Table: `currencies`

- **Model(s):** Currency
- **Soft Deletes:** No
- **Unique Constraints:** `['company_id', 'code']`
- **Model `Currency`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`

| Column         | DB Type                | Nullable | Default   | FK / Index | Fillable | Cast          |
| -------------- | ---------------------- | -------- | --------- | ---------- | -------- | ------------- |
| `id`         | `bigIncrements`      | No       | -         | PK         | No       | -             |
| `company_id` | `unsignedBigInteger` | Yes      | -         | IDX        | Yes      | -             |
| `code`       | `string(10)`         | No       | -         | -          | Yes      | -             |
| `name`       | `string(80)`         | No       | -         | -          | Yes      | -             |
| `symbol`     | `string(10)`         | Yes      | -         | -          | Yes      | -             |
| `is_default` | `boolean`            | No       | `false` | -          | Yes      | `'boolean'` |
| `is_active`  | `boolean`            | No       | `true`  | -          | Yes      | `'boolean'` |
| `created_at` | `timestamp`          | Yes      | -         | -          | No       | -             |
| `updated_at` | `timestamp`          | Yes      | -         | -          | No       | -             |
| `rate`       | `decimal(18, 6)`     | No       | `1`     | -          | Yes      | `'float'`   |

## Table: `customer_purchase_order_items`

- **Model(s):** CustomerPurchaseOrderItem
- **Soft Deletes:** No
- **Indexes:** `['customer_purchase_order_id', 'sort_order'], 'cpo_items_order_sort_idx'`
- **Model `CustomerPurchaseOrderItem`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `order()` -> `belongsTo(CustomerPurchaseOrder::class, 'customer_purchase_order_id')`; `product()` -> `belongsTo(Product::class)`

| Column                         | DB Type                | Nullable | Default | FK / Index   | Fillable | Cast          |
| ------------------------------ | ---------------------- | -------- | ------- | ------------ | -------- | ------------- |
| `id`                         | `bigIncrements`      | No       | -       | PK           | No       | -             |
| `company_id`                 | `unsignedBigInteger` | Yes      | -       | IDX          | Yes      | -             |
| `customer_purchase_order_id` | `unsignedBigInteger` | No       | -       | -            | Yes      | -             |
| `product_id`                 | `unsignedBigInteger` | Yes      | -       | FK->products | Yes      | -             |
| `sort_order`                 | `unsignedInteger`    | No       | `0`   | -            | Yes      | `'integer'` |
| `description`                | `text`               | No       | -       | -            | Yes      | -             |
| `width`                      | `decimal(12, 2)`     | Yes      | -       | -            | Yes      | `'float'`   |
| `height`                     | `decimal(12, 2)`     | Yes      | -       | -            | Yes      | `'float'`   |
| `billable_area`              | `decimal(12, 4)`     | No       | `0`   | -            | Yes      | `'float'`   |
| `quantity`                   | `decimal(12, 2)`     | No       | `1`   | -            | Yes      | `'float'`   |
| `vat_percent`                | `decimal(8, 2)`      | No       | `0`   | -            | Yes      | `'float'`   |
| `unit_price`                 | `decimal(14, 2)`     | No       | `0`   | -            | Yes      | `'float'`   |
| `discount`                   | `decimal(14, 2)`     | No       | `0`   | -            | Yes      | `'float'`   |
| `line_subtotal`              | `decimal(14, 2)`     | No       | `0`   | -            | Yes      | `'float'`   |
| `vat_amount`                 | `decimal(14, 2)`     | No       | `0`   | -            | Yes      | `'float'`   |
| `line_total`                 | `decimal(14, 2)`     | No       | `0`   | -            | Yes      | `'float'`   |
| `created_at`                 | `timestamp`          | Yes      | -       | -            | No       | -             |
| `updated_at`                 | `timestamp`          | Yes      | -       | -            | No       | -             |

## Table: `customer_purchase_orders`

- **Model(s):** CustomerPurchaseOrder
- **Soft Deletes:** No
- **Unique Constraints:** `['company_id', 'number']`
- **Indexes:** `['quotation_id', 'status'], 'cpo_quotation_status_idx'`
- **Model `CustomerPurchaseOrder`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `quotation()` -> `belongsTo(Quotation::class)`; `site()` -> `belongsTo(Site::class)`; `customer()` -> `belongsTo(Customer::class)`; `creator()` -> `belongsTo(Moderator::class, 'created_by')`; `items()` -> `hasMany(CustomerPurchaseOrderItem::class)->orderBy('sort_order')->orderBy('id')`; `invoices()` -> `hasMany(SalesInvoice::class)->orderByDesc('invoice_date')->orderByDesc('id')`

| Column                  | DB Type                | Nullable | Default        | FK / Index     | Fillable | Cast                                       |
| ----------------------- | ---------------------- | -------- | -------------- | -------------- | -------- | ------------------------------------------ |
| `id`                  | `bigIncrements`      | No       | -              | PK             | No       | -                                          |
| `company_id`          | `unsignedBigInteger` | Yes      | -              | IDX            | Yes      | -                                          |
| `quotation_id`        | `unsignedBigInteger` | Yes      | -              | FK->quotations | Yes      | -                                          |
| `number`              | `string`             | No       | -              | -              | Yes      | -                                          |
| `status`              | `string(30)`         | No       | `'accepted'` | IDX            | Yes      | `CustomerPurchaseOrderStatusEnum::class` |
| `order_date`          | `date`               | No       | -              | -              | Yes      | `'date'`                                 |
| `site_id`             | `unsignedBigInteger` | Yes      | -              | FK->sites      | Yes      | -                                          |
| `customer_id`         | `unsignedBigInteger` | Yes      | -              | FK->customers  | Yes      | -                                          |
| `customer_name`       | `string`             | No       | -              | -              | Yes      | -                                          |
| `customer_phone`      | `string`             | Yes      | -              | -              | Yes      | -                                          |
| `customer_address`    | `text`               | Yes      | -              | -              | Yes      | -                                          |
| `customer_tax_number` | `string`             | Yes      | -              | -              | Yes      | -                                          |
| `subtotal`            | `decimal(14, 2)`     | No       | `0`          | -              | Yes      | `'float'`                                |
| `total_discount`      | `decimal(14, 2)`     | No       | `0`          | -              | Yes      | `'float'`                                |
| `total_vat`           | `decimal(14, 2)`     | No       | `0`          | -              | Yes      | `'float'`                                |
| `grand_total`         | `decimal(14, 2)`     | No       | `0`          | -              | Yes      | `'float'`                                |
| `notes`               | `text`               | Yes      | -              | -              | Yes      | -                                          |
| `created_by`          | `unsignedBigInteger` | Yes      | -              | FK->moderators | Yes      | -                                          |
| `created_at`          | `timestamp`          | Yes      | -              | -              | No       | -                                          |
| `updated_at`          | `timestamp`          | Yes      | -              | -              | No       | -                                          |

## Table: `customers`

- **Model(s):** Customer
- **Soft Deletes:** Yes (`deleted_at`)
- **Indexes:** `['company_id', 'name']`
- **Model `Customer`:** `BelongsToCompany`: True | `SoftDeletes`: True | `$guarded`: `None`
  - **Relationships:** `quotations()` -> `hasMany(Quotation::class)`; `sites()` -> `hasMany(Site::class)`

| Column         | DB Type                | Nullable | Default  | FK / Index | Fillable | Cast          |
| -------------- | ---------------------- | -------- | -------- | ---------- | -------- | ------------- |
| `id`         | `bigIncrements`      | No       | -        | PK         | No       | -             |
| `company_id` | `unsignedBigInteger` | Yes      | -        | IDX        | Yes      | -             |
| `name`       | `string`             | No       | -        | -          | Yes      | -             |
| `phone`      | `string`             | Yes      | -        | -          | Yes      | -             |
| `email`      | `string`             | Yes      | -        | -          | Yes      | -             |
| `address`    | `text`               | Yes      | -        | -          | Yes      | -             |
| `tax_number` | `string`             | Yes      | -        | -          | Yes      | -             |
| `status`     | `boolean`            | No       | `true` | -          | Yes      | `'boolean'` |
| `notes`      | `text`               | Yes      | -        | -          | Yes      | -             |
| `created_at` | `timestamp`          | Yes      | -        | -          | No       | -             |
| `updated_at` | `timestamp`          | Yes      | -        | -          | No       | -             |
| `deleted_at` | `timestamp`          | Yes      | -        | -          | No       | -             |

## Table: `document_number_sequences`

- **Model(s):** DocumentNumberSequence
- **Soft Deletes:** No
- **Unique Constraints:** `['company_id', 'document_type', 'financial_year'], 'doc_sequences_company_type_year'`
- **Model `DocumentNumberSequence`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`

| Column             | DB Type                 | Nullable | Default | FK / Index | Fillable | Cast          |
| ------------------ | ----------------------- | -------- | ------- | ---------- | -------- | ------------- |
| `id`             | `bigIncrements`       | No       | -       | PK         | No       | -             |
| `company_id`     | `unsignedBigInteger`  | Yes      | -       | IDX        | Yes      | -             |
| `document_type`  | `string(40)`          | No       | -       | -          | Yes      | -             |
| `prefix`         | `string(12)`          | No       | -       | -          | Yes      | -             |
| `financial_year` | `string(12)`          | No       | -       | -          | Yes      | -             |
| `next_number`    | `unsignedInteger`     | No       | `1`   | -          | Yes      | `'integer'` |
| `pad_length`     | `unsignedTinyInteger` | No       | `4`   | -          | Yes      | `'integer'` |
| `created_at`     | `timestamp`           | Yes      | -       | -          | No       | -             |
| `updated_at`     | `timestamp`           | Yes      | -       | -          | No       | -             |

## Table: `expense_categories`

- **Model(s):** ExpenseCategory
- **Soft Deletes:** No
- **Unique Constraints:** `['company_id', 'name'], 'expense_categories_company_name'`
- **Model `ExpenseCategory`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`

| Column         | DB Type                | Nullable | Default  | FK / Index    | Fillable | Cast          |
| -------------- | ---------------------- | -------- | -------- | ------------- | -------- | ------------- |
| `id`         | `bigIncrements`      | No       | -        | PK            | No       | -             |
| `company_id` | `unsignedBigInteger` | No       | -        | FK->companies | Yes      | -             |
| `name`       | `string(80)`         | No       | -        | -             | Yes      | -             |
| `is_active`  | `boolean`            | No       | `true` | -             | Yes      | `'boolean'` |
| `created_at` | `timestamp`          | Yes      | -        | -             | No       | -             |
| `updated_at` | `timestamp`          | Yes      | -        | -             | No       | -             |

## Table: `failed_jobs`

- **Model(s):** *None (Pivot / Framework / System Table)*
- **Soft Deletes:** No

| Column         | DB Type           | Nullable | Default | FK / Index | Fillable | Cast |
| -------------- | ----------------- | -------- | ------- | ---------- | -------- | ---- |
| `id`         | `bigIncrements` | No       | -       | PK         | -        | -    |
| `uuid`       | `string`        | No       | -       | UNIQUE     | -        | -    |
| `connection` | `text`          | No       | -       | -          | -        | -    |
| `queue`      | `text`          | No       | -       | -          | -        | -    |
| `payload`    | `longText`      | No       | -       | -          | -        | -    |
| `exception`  | `longText`      | No       | -       | -          | -        | -    |
| `failed_at`  | `timestamp`     | No       | -       | -          | -        | -    |

## Table: `finance_payment_items`

- **Model(s):** FinancePaymentItem
- **Soft Deletes:** No
- **Model `FinancePaymentItem`:** `BelongsToCompany`: False | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `payment()` -> `belongsTo(FinancePayment::class, 'finance_payment_id')`; `product()` -> `belongsTo(Product::class)`

| Column                 | DB Type                  | Nullable | Default | FK / Index           | Fillable | Cast        |
| ---------------------- | ------------------------ | -------- | ------- | -------------------- | -------- | ----------- |
| `id`                 | `bigIncrements`        | No       | -       | PK                   | No       | -           |
| `finance_payment_id` | `unsignedBigInteger`   | No       | -       | FK->finance_payments | Yes      | -           |
| `product_id`         | `unsignedBigInteger`   | Yes      | -       | FK->products         | Yes      | -           |
| `product_name`       | `string(180)`          | No       | -       | -                    | Yes      | -           |
| `quantity`           | `decimal(15, 3)`       | No       | -       | -                    | Yes      | `'float'` |
| `unit_price`         | `decimal(15, 2)`       | No       | -       | -                    | Yes      | `'float'` |
| `total_price`        | `decimal(15, 2)`       | No       | -       | -                    | Yes      | `'float'` |
| `sort_order`         | `unsignedSmallInteger` | No       | `0`   | -                    | Yes      | -           |
| `created_at`         | `timestamp`            | Yes      | -       | -                    | No       | -           |
| `updated_at`         | `timestamp`            | Yes      | -       | -                    | No       | -           |

## Table: `finance_payment_notes`

- **Model(s):** FinancePaymentNote
- **Soft Deletes:** No
- **Model `FinancePaymentNote`:** `BelongsToCompany`: False | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `payment()` -> `belongsTo(FinancePayment::class, 'finance_payment_id')`

| Column                 | DB Type                  | Nullable | Default | FK / Index           | Fillable | Cast |
| ---------------------- | ------------------------ | -------- | ------- | -------------------- | -------- | ---- |
| `id`                 | `bigIncrements`        | No       | -       | PK                   | No       | -    |
| `finance_payment_id` | `unsignedBigInteger`   | No       | -       | FK->finance_payments | Yes      | -    |
| `note`               | `string(500)`          | Yes      | -       | -                    | Yes      | -    |
| `attachment_path`    | `string`               | Yes      | -       | -                    | Yes      | -    |
| `attachment_name`    | `string`               | Yes      | -       | -                    | Yes      | -    |
| `sort_order`         | `unsignedSmallInteger` | No       | `0`   | -                    | Yes      | -    |
| `created_at`         | `timestamp`            | Yes      | -       | -                    | No       | -    |
| `updated_at`         | `timestamp`            | Yes      | -       | -                    | No       | -    |

## Table: `finance_payments`

- **Model(s):** FinancePayment
- **Soft Deletes:** No
- **Unique Constraints:** `['company_id', 'number'], 'finance_payments_company_number'`
- **Indexes:** `['kind', 'status', 'payment_date']`, `['bank_account_id', 'status', 'payment_date']`
- **Model `FinancePayment`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `customer()` -> `belongsTo(Customer::class)`; `quotation()` -> `belongsTo(Quotation::class)`; `salesInvoice()` -> `belongsTo(SalesInvoice::class)`; `order()` -> `belongsTo(Order::class)`; `supplier()` -> `belongsTo(Supplier::class)`; `productPurchase()` -> `belongsTo(ProductPurchase::class)`; `site()` -> `belongsTo(Site::class)`; `employee()` -> `belongsTo(Moderator::class, 'moderator_id')`; `bankAccount()` -> `belongsTo(BankAccount::class)`; `cashInHand()` -> `belongsTo(CashInHand::class)`; `expenseCategory()` -> `belongsTo(ExpenseCategory::class)`; `noteLines()` -> `hasMany(FinancePaymentNote::class)->orderBy('sort_order')->orderBy('id')`; `items()` -> `hasMany(FinancePaymentItem::class)->orderBy('sort_order')->orderBy('id')`

| Column                              | DB Type                | Nullable | Default      | FK / Index             | Fillable | Cast                              |
| ----------------------------------- | ---------------------- | -------- | ------------ | ---------------------- | -------- | --------------------------------- |
| `id`                              | `bigIncrements`      | No       | -            | PK                     | No       | -                                 |
| `company_id`                      | `unsignedBigInteger` | Yes      | -            | IDX                    | Yes      | -                                 |
| `kind`                            | `string(30)`         | No       | -            | -                      | Yes      | `FinancePaymentKindEnum::class` |
| `number`                          | `string(40)`         | No       | -            | -                      | Yes      | -                                 |
| `payment_date`                    | `date`               | No       | -            | -                      | Yes      | `'date'`                        |
| `customer_id`                     | `unsignedBigInteger` | Yes      | -            | FK->customers          | Yes      | -                                 |
| `quotation_id`                    | `unsignedBigInteger` | Yes      | -            | FK->quotations         | Yes      | -                                 |
| `supplier_id`                     | `unsignedBigInteger` | Yes      | -            | FK->suppliers          | Yes      | -                                 |
| `product_purchase_id`             | `unsignedBigInteger` | Yes      | -            | FK->product_purchases  | Yes      | -                                 |
| `site_id`                         | `unsignedBigInteger` | Yes      | -            | FK->sites              | Yes      | -                                 |
| `moderator_id`                    | `unsignedBigInteger` | Yes      | -            | FK->moderators         | Yes      | -                                 |
| `payee_name`                      | `string`             | Yes      | -            | -                      | Yes      | -                                 |
| `expense_category`                | `string(80)`         | Yes      | -            | -                      | Yes      | -                                 |
| `method`                          | `string(20)`         | No       | -            | -                      | Yes      | `PaymentMethodEnum::class`      |
| `bank_account_id`                 | `unsignedBigInteger` | Yes      | -            | FK->bank_accounts      | Yes      | -                                 |
| `cash_in_hand_id`                 | `unsignedBigInteger` | Yes      | -            | FK->cash_in_hands      | Yes      | -                                 |
| `reference`                       | `string(100)`        | Yes      | -            | -                      | Yes      | -                                 |
| `amount`                          | `decimal(14, 2)`     | No       | `0`        | -                      | Yes      | `'float'`                       |
| `withholding_vat_rate`            | `decimal(8, 2)`      | No       | `0`        | -                      | Yes      | `'float'`                       |
| `withholding_vat_amount`          | `decimal(14, 2)`     | No       | `0`        | -                      | Yes      | `'float'`                       |
| `withholding_vat_status`          | `string(10)`         | No       | `'unpaid'` | -                      | Yes      | -                                 |
| `withholding_vat_paid_on`         | `date`               | Yes      | -            | -                      | Yes      | `'date'`                        |
| `withholding_vat_bank_account_id` | `unsignedBigInteger` | Yes      | -            | FK->bank_accounts      | Yes      | -                                 |
| `withholding_tax_rate`            | `decimal(8, 2)`      | No       | `0`        | -                      | Yes      | `'float'`                       |
| `withholding_tax_amount`          | `decimal(14, 2)`     | No       | `0`        | -                      | Yes      | `'float'`                       |
| `withholding_tax_status`          | `string(10)`         | No       | `'unpaid'` | -                      | Yes      | -                                 |
| `withholding_tax_paid_on`         | `date`               | Yes      | -            | -                      | Yes      | `'date'`                        |
| `withholding_tax_bank_account_id` | `unsignedBigInteger` | Yes      | -            | FK->bank_accounts      | Yes      | -                                 |
| `status`                          | `string(20)`         | No       | `'draft'`  | IDX                    | Yes      | -                                 |
| `notes`                           | `text`               | Yes      | -            | -                      | Yes      | -                                 |
| `created_by`                      | `unsignedBigInteger` | Yes      | -            | FK->moderators         | Yes      | -                                 |
| `confirmed_by`                    | `unsignedBigInteger` | Yes      | -            | FK->moderators         | Yes      | -                                 |
| `confirmed_at`                    | `timestamp`          | Yes      | -            | -                      | Yes      | `'datetime'`                    |
| `created_at`                      | `timestamp`          | Yes      | -            | -                      | No       | -                                 |
| `updated_at`                      | `timestamp`          | Yes      | -            | -                      | No       | -                                 |
| `sales_invoice_id`                | `unsignedBigInteger` | Yes      | -            | FK->sales_invoices     | Yes      | -                                 |
| `expense_category_id`             | `unsignedBigInteger` | Yes      | -            | FK->expense_categories | Yes      | -                                 |
| `order_id`                        | `unsignedBigInteger` | Yes      | -            | FK->orders             | Yes      | -                                 |

## Table: `gl_accounts`

- **Model(s):** GlAccount
- **Soft Deletes:** No
- **Unique Constraints:** `['company_id', 'code'], 'gl_accounts_company_code'`
- **Model `GlAccount`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`

| Column         | DB Type                | Nullable | Default  | FK / Index    | Fillable | Cast          |
| -------------- | ---------------------- | -------- | -------- | ------------- | -------- | ------------- |
| `id`         | `bigIncrements`      | No       | -        | PK            | No       | -             |
| `company_id` | `unsignedBigInteger` | No       | -        | FK->companies | Yes      | -             |
| `code`       | `string(20)`         | No       | -        | -             | Yes      | -             |
| `name`       | `string(120)`        | No       | -        | -             | Yes      | -             |
| `type`       | `string(20)`         | No       | -        | -             | Yes      | -             |
| `is_active`  | `boolean`            | No       | `true` | -             | Yes      | `'boolean'` |
| `created_at` | `timestamp`          | Yes      | -        | -             | No       | -             |
| `updated_at` | `timestamp`          | Yes      | -        | -             | No       | -             |

## Table: `inter_company_stock_transfer_items`

- **Model(s):** InterCompanyStockTransferItem
- **Soft Deletes:** No
- **Model `InterCompanyStockTransferItem`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `transfer()` -> `belongsTo(InterCompanyStockTransfer::class, 'inter_company_stock_transfer_id')`; `product()` -> `belongsTo(Product::class)`
- **DB columns NOT in `$fillable`:** `company_id`

| Column                              | DB Type                | Nullable | Default | FK / Index | Fillable | Cast        |
| ----------------------------------- | ---------------------- | -------- | ------- | ---------- | -------- | ----------- |
| `id`                              | `bigIncrements`      | No       | -       | PK         | No       | -           |
| `company_id`                      | `unsignedBigInteger` | No       | -       | IDX        | No       | -           |
| `inter_company_stock_transfer_id` | `unsignedBigInteger` | No       | -       | -          | Yes      | -           |
| `product_id`                      | `unsignedBigInteger` | No       | -       | -          | Yes      | -           |
| `destination_product_id`          | `unsignedBigInteger` | Yes      | -       | -          | Yes      | -           |
| `quantity`                        | `decimal(15, 2)`     | No       | -       | -          | Yes      | `'float'` |
| `created_at`                      | `timestamp`          | Yes      | -       | -          | No       | -           |
| `updated_at`                      | `timestamp`          | Yes      | -       | -          | No       | -           |

## Table: `inter_company_stock_transfers`

- **Model(s):** InterCompanyStockTransfer
- **Soft Deletes:** No
- **Explicit Foreign Keys:** `company_id -> companies.id`, `to_company_id -> companies.id`
- **Model `InterCompanyStockTransfer`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `toCompany()` -> `belongsTo(Company::class, 'to_company_id')`; `createdBy()` -> `belongsTo(Moderator::class, 'created_by')`; `items()` -> `hasMany(InterCompanyStockTransferItem::class)`
- **DB columns NOT in `$fillable`:** `company_id`

| Column            | DB Type                | Nullable | Default       | FK / Index     | Fillable | Cast           |
| ----------------- | ---------------------- | -------- | ------------- | -------------- | -------- | -------------- |
| `id`            | `bigIncrements`      | No       | -             | PK             | No       | -              |
| `company_id`    | `unsignedBigInteger` | No       | -             | IDX            | No       | -              |
| `to_company_id` | `unsignedBigInteger` | No       | -             | -              | Yes      | -              |
| `from_store`    | `string`             | No       | -             | -              | Yes      | -              |
| `transfer_date` | `date`               | No       | -             | -              | Yes      | `'date'`     |
| `status`        | `string(20)`         | No       | `'pending'` | IDX            | Yes      | -              |
| `notes`         | `text`               | Yes      | -             | -              | Yes      | -              |
| `created_by`    | `unsignedBigInteger` | Yes      | -             | FK->moderators | Yes      | -              |
| `approved_at`   | `timestamp`          | Yes      | -             | -              | Yes      | `'datetime'` |
| `created_at`    | `timestamp`          | Yes      | -             | -              | No       | -              |
| `updated_at`    | `timestamp`          | Yes      | -             | -              | No       | -              |
| `to_store`      | `string(50)`         | Yes      | -             | -              | Yes      | -              |

## Table: `invoice_settlements`

- **Model(s):** InvoiceSettlement
- **Soft Deletes:** No
- **Unique Constraints:** `['credit_debit_note_id', 'settlement_kind'], 'invoice_settlements_note_kind'`
- **Indexes:** `['source_type', 'source_id']`
- **Model `InvoiceSettlement`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `note()` -> `belongsTo(CreditDebitNote::class, 'credit_debit_note_id')`

| Column                   | DB Type                | Nullable | Default | FK / Index             | Fillable | Cast           |
| ------------------------ | ---------------------- | -------- | ------- | ---------------------- | -------- | -------------- |
| `id`                   | `bigIncrements`      | No       | -       | PK                     | No       | -              |
| `company_id`           | `unsignedBigInteger` | Yes      | -       | IDX                    | Yes      | -              |
| `source_type`          | `string(40)`         | No       | -       | -                      | Yes      | -              |
| `source_id`            | `unsignedBigInteger` | No       | -       | -                      | Yes      | -              |
| `credit_debit_note_id` | `unsignedBigInteger` | Yes      | -       | FK->credit_debit_notes | Yes      | -              |
| `settlement_kind`      | `string(40)`         | No       | -       | -                      | Yes      | -              |
| `amount`               | `decimal(14, 2)`     | No       | -       | -                      | Yes      | `'float'`    |
| `narration`            | `text`               | Yes      | -       | -                      | Yes      | -              |
| `posted_at`            | `timestamp`          | Yes      | -       | -                      | Yes      | `'datetime'` |
| `created_at`           | `timestamp`          | Yes      | -       | -                      | No       | -              |
| `updated_at`           | `timestamp`          | Yes      | -       | -                      | No       | -              |
| `finance_payment_id`   | `unsignedBigInteger` | Yes      | -       | FK->finance_payments   | Yes      | -              |

## Table: `job_batches`

- **Model(s):** *None (Pivot / Framework / System Table)*
- **Soft Deletes:** No

| Column             | DB Type        | Nullable | Default | FK / Index | Fillable | Cast |
| ------------------ | -------------- | -------- | ------- | ---------- | -------- | ---- |
| `id`             | `string`     | No       | -       | -          | -        | -    |
| `name`           | `string`     | No       | -       | -          | -        | -    |
| `total_jobs`     | `integer`    | No       | -       | -          | -        | -    |
| `pending_jobs`   | `integer`    | No       | -       | -          | -        | -    |
| `failed_jobs`    | `integer`    | No       | -       | -          | -        | -    |
| `failed_job_ids` | `longText`   | No       | -       | -          | -        | -    |
| `options`        | `mediumText` | Yes      | -       | -          | -        | -    |
| `cancelled_at`   | `integer`    | Yes      | -       | -          | -        | -    |
| `created_at`     | `integer`    | No       | -       | -          | -        | -    |
| `finished_at`    | `integer`    | Yes      | -       | -          | -        | -    |

## Table: `jobs`

- **Model(s):** *None (Pivot / Framework / System Table)*
- **Soft Deletes:** No

| Column           | DB Type                 | Nullable | Default | FK / Index | Fillable | Cast |
| ---------------- | ----------------------- | -------- | ------- | ---------- | -------- | ---- |
| `id`           | `bigIncrements`       | No       | -       | PK         | -        | -    |
| `queue`        | `string`              | No       | -       | IDX        | -        | -    |
| `payload`      | `longText`            | No       | -       | -          | -        | -    |
| `attempts`     | `unsignedTinyInteger` | No       | -       | -          | -        | -    |
| `reserved_at`  | `unsignedInteger`     | Yes      | -       | -          | -        | -    |
| `available_at` | `unsignedInteger`     | No       | -       | -          | -        | -    |
| `created_at`   | `unsignedInteger`     | No       | -       | -          | -        | -    |

## Table: `journal_entries`

- **Model(s):** JournalEntry
- **Soft Deletes:** No
- **Indexes:** `['company_id', 'source_type', 'source_id']`, `['company_id', 'entry_date']`
- **Model `JournalEntry`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `lines()` -> `hasMany(JournalLine::class)`

| Column          | DB Type                | Nullable | Default | FK / Index    | Fillable | Cast           |
| --------------- | ---------------------- | -------- | ------- | ------------- | -------- | -------------- |
| `id`          | `bigIncrements`      | No       | -       | PK            | No       | -              |
| `company_id`  | `unsignedBigInteger` | No       | -       | FK->companies | Yes      | -              |
| `source_type` | `string(40)`         | No       | -       | -             | Yes      | -              |
| `source_id`   | `unsignedBigInteger` | Yes      | -       | -             | Yes      | -              |
| `entry_date`  | `date`               | No       | -       | -             | Yes      | `'date'`     |
| `narration`   | `string(500)`        | Yes      | -       | -             | Yes      | -              |
| `posted_at`   | `timestamp`          | Yes      | -       | -             | Yes      | `'datetime'` |
| `created_at`  | `timestamp`          | Yes      | -       | -             | No       | -              |
| `updated_at`  | `timestamp`          | Yes      | -       | -             | No       | -              |

## Table: `journal_lines`

- **Model(s):** JournalLine
- **Soft Deletes:** No
- **Indexes:** `['line_type', 'reference_id']`
- **Model `JournalLine`:** `BelongsToCompany`: False | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `entry()` -> `belongsTo(JournalEntry::class, 'journal_entry_id')`

| Column               | DB Type                | Nullable | Default | FK / Index          | Fillable | Cast          |
| -------------------- | ---------------------- | -------- | ------- | ------------------- | -------- | ------------- |
| `id`               | `bigIncrements`      | No       | -       | PK                  | No       | -             |
| `journal_entry_id` | `unsignedBigInteger` | No       | -       | FK->journal_entries | Yes      | -             |
| `line_type`        | `string(40)`         | No       | -       | -                   | Yes      | -             |
| `reference_id`     | `unsignedBigInteger` | Yes      | -       | -                   | Yes      | `'integer'` |
| `label`            | `string(255)`        | Yes      | -       | -                   | Yes      | -             |
| `debit`            | `decimal(14, 2)`     | No       | `0`   | -                   | Yes      | `'float'`   |
| `credit`           | `decimal(14, 2)`     | No       | `0`   | -                   | Yes      | `'float'`   |
| `narration`        | `string(500)`        | Yes      | -       | -                   | Yes      | -             |
| `created_at`       | `timestamp`          | Yes      | -       | -                   | No       | -             |
| `updated_at`       | `timestamp`          | Yes      | -       | -                   | No       | -             |
| `gl_account_id`    | `unsignedBigInteger` | Yes      | -       | FK->gl_accounts     | Yes      | -             |

## Table: `media`

- **Model(s):** *None (Pivot / Framework / System Table)*
- **Soft Deletes:** No

| Column                    | DB Type                | Nullable | Default | FK / Index | Fillable | Cast |
| ------------------------- | ---------------------- | -------- | ------- | ---------- | -------- | ---- |
| `id`                    | `bigIncrements`      | No       | -       | PK         | -        | -    |
| `model_type`            | `string`             | No       | -       | -          | -        | -    |
| `model_id`              | `unsignedBigInteger` | No       | -       | -          | -        | -    |
| `uuid`                  | `uuid`               | Yes      | -       | UNIQUE     | -        | -    |
| `collection_name`       | `string`             | No       | -       | -          | -        | -    |
| `name`                  | `string`             | No       | -       | -          | -        | -    |
| `file_name`             | `string`             | No       | -       | -          | -        | -    |
| `mime_type`             | `string`             | Yes      | -       | -          | -        | -    |
| `disk`                  | `string`             | No       | -       | -          | -        | -    |
| `conversions_disk`      | `string`             | Yes      | -       | -          | -        | -    |
| `size`                  | `unsignedBigInteger` | No       | -       | -          | -        | -    |
| `manipulations`         | `json`               | No       | -       | -          | -        | -    |
| `custom_properties`     | `json`               | No       | -       | -          | -        | -    |
| `generated_conversions` | `json`               | No       | -       | -          | -        | -    |
| `responsive_images`     | `json`               | No       | -       | -          | -        | -    |
| `order_column`          | `unsignedInteger`    | Yes      | -       | IDX        | -        | -    |

## Table: `moderator_fcm_tokens`

- **Model(s):** ModeratorFcmToken
- **Soft Deletes:** No
- **Model `ModeratorFcmToken`:** `BelongsToCompany`: False | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `moderator()` -> `belongsTo(Moderator::class)`

| Column                       | DB Type                | Nullable | Default | FK / Index     | Fillable | Cast |
| ---------------------------- | ---------------------- | -------- | ------- | -------------- | -------- | ---- |
| `id`                       | `bigIncrements`      | No       | -       | PK             | No       | -    |
| `moderator_id`             | `unsignedBigInteger` | No       | -       | FK->moderators | Yes      | -    |
| `token`                    | `string(512)`        | No       | -       | UNIQUE         | Yes      | -    |
| `personal_access_token_id` | `unsignedBigInteger` | Yes      | -       | IDX            | Yes      | -    |
| `created_at`               | `timestamp`          | Yes      | -       | -              | No       | -    |
| `updated_at`               | `timestamp`          | Yes      | -       | -              | No       | -    |

## Table: `moderators`

- **Model(s):** Moderator
- **Soft Deletes:** No
- **Model `Moderator`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `deviceTokens()` -> `hasMany(ModeratorFcmToken::class)`; `sites()` -> `belongsToMany(Site::class, 'site_moderator', 'moderator_id', 'site_id') ->withTimestamps()`; `managedStore()` -> `hasOne(Store::class, 'manager_id')`
- **In `$fillable` but NOT in parsed DB columns:** `board`, `company_id`
- **DB columns NOT in `$fillable`:** `remember_token`, `type`

| Column                   | DB Type           | Nullable | Default         | FK / Index | Fillable | Cast          |
| ------------------------ | ----------------- | -------- | --------------- | ---------- | -------- | ------------- |
| `id`                   | `bigIncrements` | No       | -               | PK         | No       | -             |
| `name`                 | `string`        | No       | -               | -          | Yes      | -             |
| `email`                | `string`        | No       | -               | UNIQUE     | Yes      | -             |
| `password`             | `string`        | No       | -               | -          | Yes      | -             |
| `status`               | `string`        | No       | `'active'`    | -          | Yes      | -             |
| `type`                 | `string`        | No       | `'moderator'` | -          | No       | -             |
| `role`                 | `string`        | Yes      | -               | -          | Yes      | -             |
| `image`                | `string`        | Yes      | -               | -          | Yes      | -             |
| `permissions`          | `json`          | Yes      | -               | -          | Yes      | `'array'`   |
| `mobile_number`        | `string`        | Yes      | -               | -          | Yes      | -             |
| `remember_token`       | `string(100)`   | Yes      | -               | -          | No       | -             |
| `created_at`           | `timestamp`     | Yes      | -               | -          | No       | -             |
| `updated_at`           | `timestamp`     | Yes      | -               | -          | No       | -             |
| `fcm_token`            | `string`        | Yes      | -               | -          | Yes      | -             |
| `allow_both_companies` | `boolean`       | No       | `false`       | IDX        | Yes      | `'boolean'` |

## Table: `modules`

- **Model(s):** Module
- **Soft Deletes:** No
- **Model `Module`:** `BelongsToCompany`: False | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `children()` -> `hasMany(Module::class, 'parent_id')->orderBy('order')`; `parent()` -> `belongsTo(Module::class, 'parent_id')`

| Column            | DB Type                | Nullable | Default  | FK / Index  | Fillable | Cast          |
| ----------------- | ---------------------- | -------- | -------- | ----------- | -------- | ------------- |
| `id`            | `bigIncrements`      | No       | -        | PK          | No       | -             |
| `unique_name`   | `string`             | No       | -        | UNIQUE      | Yes      | -             |
| `name`          | `string`             | No       | -        | -           | Yes      | -             |
| `icon`          | `text`               | Yes      | -        | -           | Yes      | -             |
| `index_route`   | `string`             | Yes      | -        | -           | Yes      | -             |
| `sub_routes`    | `json`               | Yes      | -        | -           | Yes      | `'array'`   |
| `parent_id`     | `unsignedBigInteger` | Yes      | -        | FK->modules | Yes      | -             |
| `order`         | `integer`            | No       | `0`    | -           | Yes      | `'integer'` |
| `is_active`     | `boolean`            | No       | `true` | -           | Yes      | `'boolean'` |
| `required_role` | `string`             | Yes      | -        | -           | Yes      | -             |
| `created_at`    | `timestamp`          | Yes      | -        | -           | No       | -             |
| `updated_at`    | `timestamp`          | Yes      | -        | -           | No       | -             |
| `theme_color`   | `string(7)`          | Yes      | -        | -           | Yes      | -             |

## Table: `note_workflow_settings`

- **Model(s):** NoteWorkflowSetting
- **Soft Deletes:** No
- **Unique Constraints:** `['company_id', 'transaction_type'], 'note_workflow_company_type'`
- **Model `NoteWorkflowSetting`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`

| Column                | DB Type                | Nullable | Default  | FK / Index | Fillable | Cast          |
| --------------------- | ---------------------- | -------- | -------- | ---------- | -------- | ------------- |
| `id`                | `bigIncrements`      | No       | -        | PK         | No       | -             |
| `company_id`        | `unsignedBigInteger` | Yes      | -        | IDX        | Yes      | -             |
| `transaction_type`  | `string(40)`         | No       | -        | -          | Yes      | -             |
| `requires_approval` | `boolean`            | No       | `true` | -          | Yes      | `'boolean'` |
| `created_at`        | `timestamp`          | Yes      | -        | -          | No       | -             |
| `updated_at`        | `timestamp`          | Yes      | -        | -          | No       | -             |

## Table: `notifications`

- **Model(s):** *None (Pivot / Framework / System Table)*
- **Soft Deletes:** No

| Column              | DB Type                | Nullable | Default | FK / Index | Fillable | Cast |
| ------------------- | ---------------------- | -------- | ------- | ---------- | -------- | ---- |
| `id`              | `uuid`               | No       | -       | -          | -        | -    |
| `type`            | `string`             | No       | -       | -          | -        | -    |
| `notifiable_type` | `string`             | No       | -       | -          | -        | -    |
| `notifiable_id`   | `unsignedBigInteger` | No       | -       | -          | -        | -    |
| `data`            | `text`               | No       | -       | -          | -        | -    |
| `read_at`         | `timestamp`          | Yes      | -       | -          | -        | -    |
| `created_at`      | `timestamp`          | Yes      | -       | -          | -        | -    |
| `updated_at`      | `timestamp`          | Yes      | -       | -          | -        | -    |

## Table: `opening_balance_batches`

- **Model(s):** OpeningBalanceBatch
- **Soft Deletes:** No
- **Model `OpeningBalanceBatch`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `lines()` -> `hasMany(OpeningBalanceLine::class, 'batch_id')`; `journalEntry()` -> `belongsTo(JournalEntry::class, 'journal_entry_id')`

| Column               | DB Type                | Nullable | Default     | FK / Index          | Fillable | Cast           |
| -------------------- | ---------------------- | -------- | ----------- | ------------------- | -------- | -------------- |
| `id`               | `bigIncrements`      | No       | -           | PK                  | No       | -              |
| `company_id`       | `unsignedBigInteger` | No       | -           | FK->companies       | Yes      | -              |
| `as_of_date`       | `date`               | No       | -           | -                   | Yes      | `'date'`     |
| `status`           | `string(20)`         | No       | `'draft'` | -                   | Yes      | -              |
| `posted_at`        | `timestamp`          | Yes      | -           | -                   | Yes      | `'datetime'` |
| `notes`            | `text`               | Yes      | -           | -                   | Yes      | -              |
| `journal_entry_id` | `unsignedBigInteger` | Yes      | -           | FK->journal_entries | Yes      | -              |
| `created_by`       | `unsignedBigInteger` | Yes      | -           | FK->moderators      | Yes      | -              |
| `created_at`       | `timestamp`          | Yes      | -           | -                   | No       | -              |
| `updated_at`       | `timestamp`          | Yes      | -           | -                   | No       | -              |

## Table: `opening_balance_lines`

- **Model(s):** OpeningBalanceLine
- **Soft Deletes:** No
- **Model `OpeningBalanceLine`:** `BelongsToCompany`: False | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `batch()` -> `belongsTo(OpeningBalanceBatch::class, 'batch_id')`

| Column               | DB Type                | Nullable | Default | FK / Index                  | Fillable | Cast        |
| -------------------- | ---------------------- | -------- | ------- | --------------------------- | -------- | ----------- |
| `id`               | `bigIncrements`      | No       | -       | PK                          | No       | -           |
| `batch_id`         | `unsignedBigInteger` | No       | -       | FK->opening_balance_batches | Yes      | -           |
| `line_type`        | `string(40)`         | No       | -       | -                           | Yes      | -           |
| `side`             | `string(10)`         | No       | -       | -                           | Yes      | -           |
| `amount`           | `decimal(14, 2)`     | No       | -       | -                           | Yes      | `'float'` |
| `bank_account_id`  | `unsignedBigInteger` | Yes      | -       | FK->bank_accounts           | Yes      | -           |
| `cash_in_hand_id`  | `unsignedBigInteger` | Yes      | -       | FK->cash_in_hands           | Yes      | -           |
| `customer_id`      | `unsignedBigInteger` | Yes      | -       | FK->customers               | Yes      | -           |
| `supplier_id`      | `unsignedBigInteger` | Yes      | -       | FK->suppliers               | Yes      | -           |
| `product_id`       | `unsignedBigInteger` | Yes      | -       | FK->products                | Yes      | -           |
| `company_asset_id` | `unsignedBigInteger` | Yes      | -       | FK->company_assets          | Yes      | -           |
| `label`            | `string(255)`        | Yes      | -       | -                           | Yes      | -           |
| `narration`        | `string(500)`        | Yes      | -       | -                           | Yes      | -           |
| `created_at`       | `timestamp`          | Yes      | -       | -                           | No       | -           |
| `updated_at`       | `timestamp`          | Yes      | -       | -                           | No       | -           |

## Table: `order_custom_product_images`

- **Model(s):** OrderCustomProductImage
- **Soft Deletes:** No
- **Indexes:** `'order_custom_product_id', 'order_custom_product_images_order_custom_product_id_index'`
- **Model `OrderCustomProductImage`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `orderCustomProduct()` -> `belongsTo(OrderCustomProduct::class)`

| Column                      | DB Type                | Nullable | Default | FK / Index                | Fillable | Cast          |
| --------------------------- | ---------------------- | -------- | ------- | ------------------------- | -------- | ------------- |
| `id`                      | `bigIncrements`      | No       | -       | PK                        | No       | -             |
| `order_custom_product_id` | `unsignedBigInteger` | No       | -       | FK->order_custom_products | Yes      | -             |
| `image_path`              | `string`             | No       | -       | -                         | Yes      | -             |
| `sort_order`              | `integer`            | No       | `0`   | -                         | Yes      | `'integer'` |
| `created_at`              | `timestamp`          | Yes      | -       | -                         | No       | -             |
| `updated_at`              | `timestamp`          | Yes      | -       | -                         | No       | -             |

## Table: `order_custom_products`

- **Model(s):** OrderCustomProduct
- **Soft Deletes:** No
- **Model `OrderCustomProduct`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `order()` -> `belongsTo(Order::class)`; `images()` -> `hasMany(OrderCustomProductImage::class, 'order_custom_product_id')->orderBy('sort_order')`

| Column              | DB Type                | Nullable | Default | FK / Index | Fillable | Cast        |
| ------------------- | ---------------------- | -------- | ------- | ---------- | -------- | ----------- |
| `id`              | `bigIncrements`      | No       | -       | PK         | No       | -           |
| `order_id`        | `unsignedBigInteger` | No       | -       | FK->orders | Yes      | -           |
| `product_ids`     | `json`               | Yes      | -       | -          | Yes      | `'array'` |
| `product_details` | `json`               | Yes      | -       | -          | Yes      | `'array'` |
| `custom_note`     | `text`               | Yes      | -       | -          | Yes      | -           |
| `created_at`      | `timestamp`          | Yes      | -       | -          | No       | -           |
| `updated_at`      | `timestamp`          | Yes      | -       | -          | No       | -           |

## Table: `order_products`

- **Model(s):** *None (Pivot / Framework / System Table)*
- **Soft Deletes:** No
- **Indexes:** `'order_id', 'order_products_order_id_foreign'`, `'product_id', 'order_products_product_id_foreign'`

| Column              | DB Type                | Nullable | Default   | FK / Index   | Fillable | Cast |
| ------------------- | ---------------------- | -------- | --------- | ------------ | -------- | ---- |
| `id`              | `bigIncrements`      | No       | -         | PK           | -        | -    |
| `order_id`        | `unsignedBigInteger` | No       | -         | FK->orders   | -        | -    |
| `product_id`      | `unsignedBigInteger` | Yes      | -         | FK->products | -        | -    |
| `quantity`        | `decimal(10, 2)`     | Yes      | -         | -            | -        | -    |
| `created_at`      | `timestamp`          | Yes      | -         | -            | -        | -    |
| `updated_at`      | `timestamp`          | Yes      | -         | -            | -        | -    |
| `deduct_stock`    | `boolean`            | No       | `false` | -            | -        | -    |
| `deduction_store` | `string(50)`         | Yes      | -         | -            | -        | -    |
| `unit_price`      | `decimal(15, 2)`     | Yes      | -         | -            | -        | -    |
| `line_amount`     | `decimal(15, 2)`     | Yes      | -         | -            | -        | -    |

## Table: `order_return_items`

- **Model(s):** OrderReturnItem
- **Soft Deletes:** No
- **Indexes:** `'order_return_id', 'order_return_items_return_id_index'`, `'order_id', 'order_return_items_order_id_index'`, `'product_id', 'order_return_items_product_id_index'`
- **Model `OrderReturnItem`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `orderReturn()` -> `belongsTo(OrderReturn::class)`; `order()` -> `belongsTo(Order::class)`; `product()` -> `belongsTo(Product::class)`

| Column               | DB Type                | Nullable | Default   | FK / Index        | Fillable | Cast          |
| -------------------- | ---------------------- | -------- | --------- | ----------------- | -------- | ------------- |
| `id`               | `bigIncrements`      | No       | -         | PK                | No       | -             |
| `order_return_id`  | `unsignedBigInteger` | No       | -         | FK->order_returns | Yes      | -             |
| `order_id`         | `unsignedBigInteger` | Yes      | -         | FK->orders        | Yes      | -             |
| `product_id`       | `unsignedBigInteger` | Yes      | -         | FK->products      | Yes      | -             |
| `ordered_quantity` | `decimal(10, 2)`     | No       | `0`     | -                 | Yes      | -             |
| `return_quantity`  | `decimal(10, 2)`     | No       | `0`     | -                 | Yes      | -             |
| `unit_type`        | `string`             | Yes      | -         | -                 | Yes      | -             |
| `created_at`       | `timestamp`          | Yes      | -         | -                 | No       | -             |
| `updated_at`       | `timestamp`          | Yes      | -         | -                 | No       | -             |
| `adjust_stock`     | `boolean`            | No       | `false` | -                 | Yes      | `'boolean'` |
| `stock_location`   | `string(50)`         | Yes      | -         | -                 | Yes      | -             |

## Table: `order_returns`

- **Model(s):** OrderReturn
- **Soft Deletes:** No
- **Indexes:** `'order_id', 'order_returns_order_id_index'`, `'site_id', 'order_returns_site_id_index'`, `'manager_id', 'order_returns_manager_id_index'`, `'status', 'order_returns_status_index'`, `'store_id', 'order_returns_store_id_index'`
- **Model `OrderReturn`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `createdBy()` -> `belongsTo(Moderator::class, 'created_by')`; `order()` -> `belongsTo(Order::class)`; `site()` -> `belongsTo(Site::class)`; `store()` -> `belongsTo(Moderator::class, 'store_id')`; `manager()` -> `belongsTo(Moderator::class, 'store_id')`; `items()` -> `hasMany(OrderReturnItem::class)`
- **DB columns NOT in `$fillable`:** `ordered_quantity`, `return_quantity`

| Column               | DB Type                | Nullable | Default                           | FK / Index     | Fillable | Cast       |
| -------------------- | ---------------------- | -------- | --------------------------------- | -------------- | -------- | ---------- |
| `id`               | `bigIncrements`      | No       | -                                 | PK             | No       | -          |
| `order_id`         | `unsignedBigInteger` | No       | -                                 | FK->orders     | Yes      | -          |
| `site_id`          | `unsignedBigInteger` | Yes      | -                                 | FK->sites      | Yes      | -          |
| `type`             | `string`             | Yes      | -                                 | -              | Yes      | -          |
| `date`             | `date`               | No       | -                                 | -              | Yes      | `'date'` |
| `status`           | `string`             | No       | `'pending'`                     | -              | Yes      | -          |
| `reason`           | `text`               | Yes      | -                                 | -              | Yes      | -          |
| `created_at`       | `timestamp`          | Yes      | -                                 | -              | No       | -          |
| `updated_at`       | `timestamp`          | Yes      | -                                 | -              | No       | -          |
| `creator_type`     | `enum($enumValues)`  | No       | `CreatorTypeEnum::Other->value` | -              | Yes      | -          |
| `store_id`         | `unsignedBigInteger` | Yes      | -                                 | FK->moderators | Yes      | -          |
| `ordered_quantity` | `decimal(10, 2)`     | No       | `0`                             | -              | No       | -          |
| `return_quantity`  | `decimal(10, 2)`     | No       | `0`                             | -              | No       | -          |
| `created_by`       | `unsignedBigInteger` | Yes      | -                                 | FK->moderators | Yes      | -          |

## Table: `orders`

- **Model(s):** Order
- **Soft Deletes:** Yes (`deleted_at`)
- **Indexes:** `'site_id', 'orders_site_id_index'`, `'transport_manager_id', 'orders_transport_manager_id_index'`, `'drop_location', 'orders_drop_location_index'`, `'store', 'orders_store_index'`
- **Model `Order`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `siteManager()` -> `belongsTo(\App\Models\Moderator::class, 'site_manager_id')`; `createdBy()` -> `belongsTo(Moderator::class, 'created_by')`; `transportManager()` -> `belongsTo(\App\Models\Moderator::class, 'transport_manager_id')`; `site()` -> `belongsTo(Site::class)`; `generatedPurchase()` -> `belongsTo(ProductPurchase::class, 'generated_purchase_id')`; `customer()` -> `belongsTo(Customer::class)`; `products()` -> `belongsToMany(Product::class, 'order_products') ->withPivot('quantity', 'unit_price', 'line_amount', 'deduct_stock', 'deduction_store') ->withTimestamps()`; `customProducts()` -> `hasMany(OrderCustomProduct::class)`; `parentOrder()` -> `belongsTo(Order::class, 'parent_order_id')`; `relatedOrders()` -> `hasMany(Order::class, 'parent_order_id')`
- **DB columns NOT in `$fillable`:** `amount`, `approved_at`, `approved_by`, `completed_at`, `completed_by`, `driver_name`, `is_completed`, `quantity`, `store`, `vehicle_number`

| Column                         | DB Type                                           | Nullable | Default                             | FK / Index            | Fillable | Cast                       |
| ------------------------------ | ------------------------------------------------- | -------- | ----------------------------------- | --------------------- | -------- | -------------------------- |
| `id`                         | `bigIncrements`                                 | No       | -                                   | PK                    | No       | -                          |
| `site_manager_id`            | `unsignedBigInteger`                            | Yes      | -                                   | FK->moderators        | Yes      | -                          |
| `store`                      | `string`                                        | Yes      | -                                   | -                     | No       | -                          |
| `transport_manager_id`       | `unsignedBigInteger`                            | Yes      | -                                   | FK->moderators        | Yes      | -                          |
| `site_id`                    | `unsignedBigInteger`                            | Yes      | -                                   | FK->sites             | Yes      | -                          |
| `expected_delivery_date`     | `date`                                          | Yes      | -                                   | -                     | Yes      | `'date'`                 |
| `quantity`                   | `decimal(10, 2)`                                | Yes      | -                                   | -                     | No       | -                          |
| `amount`                     | `decimal(15, 2)`                                | Yes      | -                                   | -                     | No       | -                          |
| `status`                     | `enum(array_map(static fn (OrderStatusEnum $e)` | No       | `OrderStatusEnum::Pending->value` | -                     | Yes      | `OrderStatusEnum::class` |
| `product_status`             | `json`                                          | Yes      | -                                   | -                     | Yes      | `'array'`                |
| `product_driver_details`     | `json`                                          | Yes      | -                                   | -                     | Yes      | `'array'`                |
| `priority`                   | `string`                                        | Yes      | -                                   | -                     | Yes      | -                          |
| `note`                       | `text`                                          | Yes      | -                                   | -                     | Yes      | -                          |
| `rejected_note`              | `text`                                          | Yes      | -                                   | -                     | Yes      | -                          |
| `product_rejection_notes`    | `json`                                          | Yes      | -                                   | -                     | Yes      | `'array'`                |
| `drop_location`              | `string`                                        | Yes      | -                                   | -                     | Yes      | -                          |
| `is_completed`               | `boolean`                                       | No       | `false`                           | -                     | No       | -                          |
| `is_lpo`                     | `boolean`                                       | No       | `false`                           | -                     | Yes      | `'boolean'`              |
| `is_custom_product`          | `boolean`                                       | No       | `false`                           | -                     | Yes      | `'boolean'`              |
| `supplier_id`                | `json`                                          | Yes      | -                                   | -                     | Yes      | `'array'`                |
| `completed_at`               | `timestamp`                                     | Yes      | -                                   | -                     | No       | -                          |
| `completed_by`               | `unsignedBigInteger`                            | Yes      | -                                   | FK->moderators        | No       | -                          |
| `approved_by`                | `unsignedBigInteger`                            | Yes      | -                                   | FK->moderators        | No       | -                          |
| `approved_at`                | `timestamp`                                     | Yes      | -                                   | -                     | No       | -                          |
| `created_at`                 | `timestamp`                                     | Yes      | -                                   | -                     | No       | -                          |
| `updated_at`                 | `timestamp`                                     | Yes      | -                                   | -                     | No       | -                          |
| `deleted_at`                 | `timestamp`                                     | Yes      | -                                   | -                     | No       | -                          |
| `driver_name`                | `string`                                        | Yes      | -                                   | -                     | No       | -                          |
| `vehicle_number`             | `string`                                        | Yes      | -                                   | -                     | No       | -                          |
| `is_transport`               | `json`                                          | Yes      | -                                   | -                     | Yes      | `'array'`                |
| `transfer_to_island`         | `json`                                          | Yes      | -                                   | -                     | Yes      | `'array'`                |
| `created_by`                 | `unsignedBigInteger`                            | Yes      | -                                   | FK->moderators        | Yes      | -                          |
| `buyer_company_id`           | `unsignedBigInteger`                            | Yes      | -                                   | FK->companies         | Yes      | -                          |
| `buyer_site_id`              | `unsignedBigInteger`                            | Yes      | -                                   | FK->sites             | Yes      | -                          |
| `generated_purchase_id`      | `unsignedBigInteger`                            | Yes      | -                                   | FK->product_purchases | Yes      | -                          |
| `generated_order_id`         | `unsignedBigInteger`                            | Yes      | -                                   | FK->orders            | Yes      | -                          |
| `source_enterprise_order_id` | `unsignedBigInteger`                            | Yes      | -                                   | FK->orders            | Yes      | -                          |
| `customer_id`                | `unsignedBigInteger`                            | Yes      | -                                   | FK->customers         | Yes      | -                          |
| `subtotal`                   | `decimal(15, 2)`                                | Yes      | -                                   | -                     | Yes      | `'float'`                |
| `vat_percent`                | `decimal(8, 2)`                                 | Yes      | -                                   | -                     | Yes      | `'float'`                |
| `total_vat`                  | `decimal(15, 2)`                                | Yes      | -                                   | -                     | Yes      | `'float'`                |
| `grand_total`                | `decimal(15, 2)`                                | Yes      | -                                   | -                     | Yes      | `'float'`                |
| `other_charges`              | `decimal(15, 2)`                                | No       | `0`                               | -                     | Yes      | `'float'`                |
| `other_charges_note`         | `string(255)`                                   | Yes      | -                                   | -                     | Yes      | -                          |

## Table: `party_ledger_entries`

- **Model(s):** PartyLedgerEntry
- **Soft Deletes:** No
- **Unique Constraints:** `['credit_debit_note_id', 'entry_code'], 'party_ledger_note_code'`
- **Indexes:** `['customer_id', 'posted_at']`, `['supplier_id', 'posted_at']`
- **Model `PartyLedgerEntry`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `note()` -> `belongsTo(CreditDebitNote::class, 'credit_debit_note_id')`; `customer()` -> `belongsTo(Customer::class)`; `supplier()` -> `belongsTo(Supplier::class)`

| Column                   | DB Type                | Nullable | Default | FK / Index             | Fillable | Cast           |
| ------------------------ | ---------------------- | -------- | ------- | ---------------------- | -------- | -------------- |
| `id`                   | `bigIncrements`      | No       | -       | PK                     | No       | -              |
| `company_id`           | `unsignedBigInteger` | Yes      | -       | IDX                    | Yes      | -              |
| `credit_debit_note_id` | `unsignedBigInteger` | No       | -       | FK->credit_debit_notes | Yes      | -              |
| `customer_id`          | `unsignedBigInteger` | Yes      | -       | FK->customers          | Yes      | -              |
| `supplier_id`          | `unsignedBigInteger` | Yes      | -       | FK->suppliers          | Yes      | -              |
| `entry_code`           | `string(40)`         | No       | -       | -                      | Yes      | -              |
| `entry_side`           | `string(10)`         | No       | -       | -                      | Yes      | -              |
| `amount`               | `decimal(14, 2)`     | No       | -       | -                      | Yes      | `'float'`    |
| `settlement_method`    | `string(40)`         | No       | -       | -                      | Yes      | -              |
| `narration`            | `text`               | Yes      | -       | -                      | Yes      | -              |
| `posted_at`            | `timestamp`          | Yes      | -       | -                      | Yes      | `'datetime'` |
| `created_at`           | `timestamp`          | Yes      | -       | -                      | No       | -              |
| `updated_at`           | `timestamp`          | Yes      | -       | -                      | No       | -              |

## Table: `password_reset_tokens`

- **Model(s):** *None (Pivot / Framework / System Table)*
- **Soft Deletes:** No

| Column         | DB Type       | Nullable | Default | FK / Index | Fillable | Cast |
| -------------- | ------------- | -------- | ------- | ---------- | -------- | ---- |
| `email`      | `string`    | No       | -       | -          | -        | -    |
| `token`      | `string`    | No       | -       | -          | -        | -    |
| `created_at` | `timestamp` | Yes      | -       | -          | -        | -    |

## Table: `permissions`

- **Model(s):** Permission
- **Soft Deletes:** No
- **Model `Permission`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `roles()` -> `belongsToMany(Role::class, 'role_permission') ->withTimestamps()`

| Column         | DB Type           | Nullable | Default | FK / Index | Fillable | Cast |
| -------------- | ----------------- | -------- | ------- | ---------- | -------- | ---- |
| `id`         | `bigIncrements` | No       | -       | PK         | No       | -    |
| `slug`       | `string`        | No       | -       | UNIQUE     | Yes      | -    |
| `name`       | `string`        | No       | -       | -          | Yes      | -    |
| `group`      | `string`        | Yes      | -       | -          | Yes      | -    |
| `created_at` | `timestamp`     | Yes      | -       | -          | No       | -    |
| `updated_at` | `timestamp`     | Yes      | -       | -          | No       | -    |

## Table: `personal_access_tokens`

- **Model(s):** *None (Pivot / Framework / System Table)*
- **Soft Deletes:** No

| Column             | DB Type                | Nullable | Default | FK / Index | Fillable | Cast |
| ------------------ | ---------------------- | -------- | ------- | ---------- | -------- | ---- |
| `id`             | `bigIncrements`      | No       | -       | PK         | -        | -    |
| `tokenable_type` | `string`             | No       | -       | -          | -        | -    |
| `tokenable_id`   | `unsignedBigInteger` | No       | -       | -          | -        | -    |
| `name`           | `string`             | No       | -       | -          | -        | -    |
| `token`          | `string(64)`         | No       | -       | UNIQUE     | -        | -    |
| `abilities`      | `text`               | Yes      | -       | -          | -        | -    |
| `last_used_at`   | `timestamp`          | Yes      | -       | -          | -        | -    |
| `expires_at`     | `timestamp`          | Yes      | -       | -          | -        | -    |
| `created_at`     | `timestamp`          | Yes      | -       | -          | -        | -    |
| `updated_at`     | `timestamp`          | Yes      | -       | -          | -        | -    |

## Table: `print_notes`

- **Model(s):** PrintNote
- **Soft Deletes:** No
- **Model `PrintNote`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `site()` -> `belongsTo(Site::class)`; `createdBy()` -> `belongsTo(Moderator::class, 'created_by')`

| Column              | DB Type                | Nullable | Default | FK / Index     | Fillable | Cast |
| ------------------- | ---------------------- | -------- | ------- | -------------- | -------- | ---- |
| `id`              | `bigIncrements`      | No       | -       | PK             | No       | -    |
| `site_id`         | `unsignedBigInteger` | Yes      | -       | FK->sites      | Yes      | -    |
| `driver_details`  | `string`             | Yes      | -       | -              | Yes      | -    |
| `vehicle_details` | `string`             | Yes      | -       | -              | Yes      | -    |
| `note`            | `text`               | Yes      | -       | -              | Yes      | -    |
| `created_by`      | `unsignedBigInteger` | Yes      | -       | FK->moderators | Yes      | -    |
| `created_at`      | `timestamp`          | Yes      | -       | -              | No       | -    |
| `updated_at`      | `timestamp`          | Yes      | -       | -              | No       | -    |

## Table: `product_images`

- **Model(s):** ProductImage
- **Soft Deletes:** No
- **Indexes:** `'product_id'`
- **Model `ProductImage`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `product()` -> `belongsTo(Product::class)`

| Column         | DB Type                | Nullable | Default | FK / Index   | Fillable | Cast          |
| -------------- | ---------------------- | -------- | ------- | ------------ | -------- | ------------- |
| `id`         | `bigIncrements`      | No       | -       | PK           | No       | -             |
| `product_id` | `unsignedBigInteger` | No       | -       | FK->products | Yes      | -             |
| `image_path` | `string(255)`        | No       | -       | -            | Yes      | -             |
| `image_name` | `string(255)`        | Yes      | -       | -            | Yes      | -             |
| `order`      | `integer`            | No       | `0`   | -            | Yes      | `'integer'` |
| `created_at` | `timestamp`          | Yes      | -       | -            | No       | -             |
| `updated_at` | `timestamp`          | Yes      | -       | -            | No       | -             |

## Table: `product_materials`

- **Model(s):** *None (Pivot / Framework / System Table)*
- **Soft Deletes:** No
- **Unique Constraints:** `['product_id', 'material_id'], 'product_materials_product_id_material_id_unique'`
- **Indexes:** `'material_id', 'product_materials_material_id_foreign'`

| Column          | DB Type                | Nullable | Default | FK / Index   | Fillable | Cast |
| --------------- | ---------------------- | -------- | ------- | ------------ | -------- | ---- |
| `id`          | `bigIncrements`      | No       | -       | PK           | -        | -    |
| `product_id`  | `unsignedBigInteger` | No       | -       | FK->products | -        | -    |
| `material_id` | `unsignedBigInteger` | No       | -       | FK->products | -        | -    |
| `quantity`    | `decimal(10, 2)`     | No       | -       | -            | -        | -    |
| `unit_type`   | `string`             | Yes      | -       | -            | -        | -    |
| `created_at`  | `timestamp`          | Yes      | -       | -            | -        | -    |
| `updated_at`  | `timestamp`          | Yes      | -       | -            | -        | -    |

## Table: `product_purchase_items`

- **Model(s):** ProductPurchaseItem
- **Soft Deletes:** No
- **Indexes:** `'product_purchase_id'`, `'product_id'`
- **Model `ProductPurchaseItem`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `productPurchase()` -> `belongsTo(ProductPurchase::class, 'product_purchase_id')`; `product()` -> `belongsTo(Product::class)`

| Column                  | DB Type                | Nullable | Default | FK / Index            | Fillable | Cast            |
| ----------------------- | ---------------------- | -------- | ------- | --------------------- | -------- | --------------- |
| `id`                  | `bigIncrements`      | No       | -       | PK                    | No       | -               |
| `product_purchase_id` | `unsignedBigInteger` | No       | -       | FK->product_purchases | Yes      | -               |
| `product_id`          | `unsignedBigInteger` | No       | -       | FK->products          | Yes      | -               |
| `quantity`            | `decimal(15, 3)`     | No       | `0`   | -                     | Yes      | `'decimal:2'` |
| `unit_price`          | `decimal(15, 2)`     | No       | `0`   | -                     | Yes      | `'decimal:2'` |
| `total_price`         | `decimal(15, 2)`     | No       | `0`   | -                     | Yes      | `'decimal:2'` |
| `created_at`          | `timestamp`          | Yes      | -       | -                     | No       | -               |
| `updated_at`          | `timestamp`          | Yes      | -       | -                     | No       | -               |
| `stock_location`      | `string(50)`         | Yes      | -       | -                     | Yes      | -               |

## Table: `product_purchases`

- **Model(s):** ProductPurchase
- **Soft Deletes:** No
- **Indexes:** `'purchase_number'`, `'supplier_id'`
- **Model `ProductPurchase`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `supplier()` -> `belongsTo(Supplier::class)`; `site()` -> `belongsTo(Site::class)`; `generatedOrder()` -> `belongsTo(Order::class, 'generated_order_id')`; `hariSale()` -> `hasOne(Quotation::class, 'source_purchase_id')`; `items()` -> `hasMany(ProductPurchaseItem::class, 'product_purchase_id')`; `creator()` -> `belongsTo(Moderator::class, 'created_by')`; `products()` -> `belongsToMany(Product::class, 'product_purchase_items', 'product_purchase_id', 'product_id') ->withPivot('quantity', 'unit_price', 'total_price') ->withTimestamps()`

| Column                 | DB Type                | Nullable | Default  | FK / Index     | Fillable | Cast          |
| ---------------------- | ---------------------- | -------- | -------- | -------------- | -------- | ------------- |
| `id`                 | `bigIncrements`      | No       | -        | PK             | No       | -             |
| `supplier_id`        | `unsignedBigInteger` | No       | -        | FK->suppliers  | Yes      | -             |
| `purchase_date`      | `date`               | No       | -        | IDX            | Yes      | `'date'`    |
| `purchase_number`    | `string`             | No       | -        | UNIQUE         | Yes      | -             |
| `total_amount`       | `decimal(15, 2)`     | No       | `0`    | -              | Yes      | `'float'`   |
| `notes`              | `text`               | Yes      | -        | -              | Yes      | -             |
| `status`             | `boolean`            | No       | `true` | -              | Yes      | `'boolean'` |
| `created_by`         | `unsignedBigInteger` | Yes      | -        | FK->moderators | Yes      | -             |
| `created_at`         | `timestamp`          | Yes      | -        | -              | No       | -             |
| `updated_at`         | `timestamp`          | Yes      | -        | -              | No       | -             |
| `site_id`            | `unsignedBigInteger` | Yes      | -        | FK->sites      | Yes      | -             |
| `currency`           | `string(10)`         | No       | `'FC'` | -              | Yes      | -             |
| `other_charges`      | `decimal(15, 2)`     | No       | `0`    | -              | Yes      | `'float'`   |
| `other_charges_note` | `string(255)`        | Yes      | -        | -              | Yes      | -             |
| `vat_percent`        | `decimal(8, 2)`      | No       | `0`    | -              | Yes      | `'float'`   |
| `vat_amount`         | `decimal(15, 2)`     | No       | `0`    | -              | Yes      | `'float'`   |
| `exchange_rate`      | `decimal(18, 6)`     | No       | `1`    | -              | Yes      | `'float'`   |
| `generated_order_id` | `unsignedBigInteger` | Yes      | -        | FK->orders     | Yes      | -             |

## Table: `products`

- **Model(s):** Material, Product
- **Soft Deletes:** No
- **Model `Material`:** `BelongsToCompany`: False | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `products()` -> `belongsToMany(Product::class, 'product_materials', 'material_id', 'product_id') ->whereIn('is_product', [1, 2]) ->withPivot('quantity', 'unit_type') ->withTimestamps()`; `stocks()` -> `hasMany(Stock::class, 'product_id')`
- **Model `Product`:** `BelongsToCompany`: True | `SoftDeletes`: False | `$guarded`: `None`
  - **Relationships:** `category()` -> `belongsTo(Category::class)`; `storeManager()` -> `belongsTo(Moderator::class, 'store_manager_id')`; `stocks()` -> `hasMany(Stock::class)`; `orders()` -> `hasMany(Order::class)`; `orderProducts()` -> `belongsToMany(Order::class, 'order_products') ->withPivot('quantity') ->withTimestamps()`; `stockTransfers()` -> `belongsToMany(StockTransfer::class, 'stock_transfer_products') ->withPivot('quantity') ->withTimestamps()`; `wastages()` -> `belongsToMany(Wastage::class, 'wastage_products') ->withPivot('quantity', 'wastage_qty', 'unit_type', 'adjust_stock') ->withTimestamps()`; `productImages()` -> `hasMany(ProductImage::class, 'product_id')->orderBy('order')`; `materials()` -> `belongsToMany(Product::class, 'product_materials', 'product_id', 'material_id') ->whereIn('is_product', [0, 1, 2]) ->withPivot('quantity', 'unit_type') ->withTimestamps()`

| Column                   | DB Type                | Nullable | Default  | FK / Index | Fillable | Cast |
| ------------------------ | ---------------------- | -------- | -------- | ---------- | -------- | ---- |
| `id`                   | `bigIncrements`      | No       | -        | PK         | No       | -    |
| `product_name`         | `string`             | No       | -        | -          | No       | -    |
| `category_id`          | `unsignedBigInteger` | Yes      | -        | -          | No       | -    |
| `type`                 | `string`             | Yes      | -        | -          | No       | -    |
| `store`                | `string`             | Yes      | -        | -          | No       | -    |
| `store_manager_id`     | `unsignedBigInteger` | Yes      | -        | -          | No       | -    |
| `image`                | `string`             | Yes      | -        | -          | No       | -    |
| `unit_type`            | `string`             | Yes      | -        | -          | No       | -    |
| `low_stock_threshold`  | `integer`            | Yes      | -        | -          | No       | -    |
| `available_qty`        | `decimal(10, 2)`     | Yes      | -        | -          | No       | -    |
| `status`               | `boolean`            | No       | `true` | -          | No       | -    |
| `is_product`           | `tinyInteger`        | No       | `1`    | -          | No       | -    |
| `created_at`           | `timestamp`          | Yes      | -        | -          | No       | -    |
| `updated_at`           | `timestamp`          | Yes      | -        | -          | No       | -    |
| `store_stock_settings` | `json`               | Yes      | -        | -          | No       | -    |
| `item_type`            | `string(100)`        | Yes      | -        | -          | No       | -    |
| `sku`                  | `string(100)`        | Yes      | -        | -          | No       | -    |
| `description`          | `text`               | Yes      | -        | -          | No       | -    |
| `purchase_unit`        | `string`             | Yes      | -        | -          | No       | -    |
| `conversion_rate`      | `decimal(16, 4)`     | No       | `1`    | -          | No       | -    |
| `selling_price`        | `decimal(15, 2)`     | Yes      | -        | -          | No       | -    |

-  - ## Table: `role_permission`
