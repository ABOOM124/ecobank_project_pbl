# EcoBank --- Software Product Requirements Document (PRD)

> **Document purpose:** This document is the single source of truth for
> the EcoBank website's product scope, user roles, workflows, functional
> behavior, data model, and acceptance criteria.\
> **Source basis:** Project software-development documentation,
> *Aplikasi Pengelolaan Bank Sampah* (51 pages).\
> **Product type:** Web-based waste-bank management platform.\
> **Language:** Indonesian user interface.\
> **Operating scope:** One waste bank, with multiple management
> accounts.

------------------------------------------------------------------------

## 1. Product Overview

### 1.1 Product summary

EcoBank is a web application for digitally managing a waste bank's
customer accounts, recyclable-waste price catalog, waste deposits,
customer balances, withdrawals, transaction history, and operational
reporting.

The application replaces manual recording workflows that can cause
transaction-entry errors, inaccurate balance calculations, slow
reporting, and limited transparency for customers.

### 1.2 Product goals

1.  Digitize the recording of waste deposits and balance withdrawals.
2.  Calculate deposit values automatically from measured weight and the
    applicable price per kilogram.
3.  Keep customer balances consistent with recorded financial
    transactions.
4.  Give customers transparent access to current waste prices, balances,
    and personal transaction history.
5.  Give waste-bank staff tools to manage transactions, prices, and
    operational summaries.
6.  Provide an overview of collected waste and transaction activity for
    reporting.

### 1.3 Scope boundaries

-   The system serves **one waste bank**. It is not a multi-tenant
    platform for registering and separating multiple waste-bank
    organizations.
-   A single waste bank may have multiple management/staff accounts.
-   Customers can register through the public website.
-   Management accounts are provisioned by the waste bank; there is no
    public management registration.
-   Waste deposits are recorded by staff at the physical waste-bank
    counter. The customer-facing deposit page is informational and helps
    users browse accepted waste categories; it does not independently
    complete a weighed deposit.
-   The system manages account balances and withdrawal records. The
    source document describes bank/e-wallet destination details and
    staff processing, but does not fully define an automated
    payment-gateway integration.

### 1.4 Out of scope unless separately approved

-   Managing multiple waste-bank organizations in one installation.
-   Public self-registration for staff/administrators.
-   Automatic weighing-device integration.
-   Automatic bank or e-wallet disbursement through a payment gateway.
-   Mobile-native applications.
-   A fully specified notification/push-notification service.
-   A defined environmental-impact conversion formula.
-   A defined leaderboard scoring formula.

------------------------------------------------------------------------

## 2. User Roles and Access Control

The application has two primary roles.

### 2.1 Customer (`User`)

A customer uses EcoBank to: - Register an account and log in. - View
their dashboard and account profile. - View their current Rupiah
balance. - Browse waste categories and current purchase prices per
kilogram. - View their own deposit and withdrawal history. - View their
ranking/position where the ranking feature is implemented. - Review
information about waste deposits before visiting the waste bank.

Customers must only be able to access their own private account,
balance, and transaction data.

### 2.2 Waste-bank staff (`Pengurus` / `Admin`)

A staff member uses EcoBank to: - Log in using an account provisioned by
the waste bank. - View the operational dashboard. - Find/select a
customer for a counter transaction. - Record waste deposits and
cash/balance withdrawals. - View transaction records they personally
processed. - View aggregate waste-bank transactions and reports. - View
and update the waste-price catalog. - View profile information and log
out.

Multiple staff accounts may operate within the same waste-bank data set.
Every transaction must identify the staff account that recorded or
processed it.

### 2.3 Authorization rules

  Capability                                           Customer   Staff
  --------------------------------- --------------------------- -------
  Public landing page                                       Yes     Yes
  Self-registration                                         Yes      No
  Login / logout                                            Yes     Yes
  View personal dashboard                                   Yes      No
  View operational dashboard                                 No     Yes
  View own balance                                          Yes      No
  View own transaction history                              Yes      No
  Browse waste prices                                       Yes     Yes
  Create/edit waste-price entries                            No     Yes
  Record a deposit                                           No     Yes
  Record a withdrawal                                        No     Yes
  View own staff activity history                            No     Yes
  View global waste-bank reports                             No     Yes
  View customer ranking               As presented to customers     Yes

Authorization must be enforced by the application/backend, not merely by
hiding navigation items in the frontend.

------------------------------------------------------------------------

## 3. Information Architecture and Pages

### 3.1 Public pages

#### 3.1.1 Landing page

**Purpose:** Introduce EcoBank and direct visitors to authentication.

**Required content and behavior:** - EcoBank identity/brand. - Hero
section communicating the value proposition: easier waste-bank
management and meaningful recycling. - Short explanation of the platform
and how it works. - Primary calls to action for login and customer
registration. - Informational sections describing the service and
environmental/community impact. - Footer with relevant site
navigation/information.

The source design shows a dark, photographic hero area, followed by an
introduction, an explanatory waste/recycling section, impact statistics,
a map-style section, and a footer. Exact copy, imagery, and map data are
content decisions rather than established system rules.

#### 3.1.2 Login page

**Fields:** - Email - Password

**Behavior:** 1. User submits credentials. 2. System validates the
credentials. 3. System determines the account role. 4. Customer is
redirected to the customer dashboard. 5. Staff is redirected to the
staff dashboard. 6. Invalid or missing credentials produce a clear error
message (the source specifies "Email atau Password Salah").

Provide navigation to customer registration and a password-recovery
entry point. The actual password-recovery workflow is not specified in
the source and requires a product decision before implementation.

#### 3.1.3 Customer registration page

**Purpose:** Allow a new customer to create an account.

The documented registration form includes: - Full name - Phone number -
Email - Password - Password confirmation

The account is stored and can subsequently be used to log in. The
general data-design section also lists an address field for the
customer, while the registration description in the interface section
does not consistently include it. Confirm whether address is mandatory
or part of profile completion.

Staff accounts must not be created through this page.

### 3.2 Authenticated customer pages

#### 3.2.1 Customer dashboard

**Purpose:** Give each customer a personal overview.

**Required information:** - Personalized greeting/profile summary. -
Current balance in Rupiah. - Summary of personal deposit activity. -
Monthly deposit ranking/statistic where ranking is enabled. - Current
waste-price summary or quick access to the price catalog. - Quick
navigation to deposit information, prices, history, and profile.

The dashboard design includes promotional/informational content and a
prominent balance card. Any environmental-impact value displayed must be
based on a defined calculation; do not invent a conversion formula.

#### 3.2.2 Deposit information (`Setor Sampah`)

**Purpose:** Help customers identify accepted waste categories and
prepare for a physical deposit.

The documented categories are: - Plastic - Paper - Metal - Glass -
Electronic waste - Textile

The page may show the current price list and category shortcuts. The
actual weighing and financial deposit transaction is performed by staff
at the waste-bank counter.

#### 3.2.3 Waste price catalog (`Layanan` / `Daftar Harga`)

**Purpose:** Show accepted waste types and their current purchase
prices.

**Required behavior:** - Display waste categories and their price per
kilogram. - Provide a search field to find a waste type. - Make the
price easy to understand and visibly identify the unit as Rupiah per
kilogram. - Display current values from the system's waste catalog.

Customers have read-only access. Staff can add/edit catalog entries and
save updated prices. The source explicitly describes editing existing
prices; whether staff can create, deactivate, or delete categories is
not fully specified.

#### 3.2.4 Customer transaction history (`Riwayat`)

**Purpose:** Show the authenticated customer's own transaction records.

**Required content:** - Date/time - Transaction type (deposit or
withdrawal) - Waste type and weight for deposits - Transaction
amount/subtotal in Rupiah - Status, where the workflow supports statuses

The documented interface also shows summary cards and a balance panel on
the side, including recent balance additions/mutations. Provide
pagination or another way to access older records.

**Privacy rule:** Query/filter records using the authenticated
customer's ID. A customer must never be able to view another customer's
history by changing a URL, query parameter, or request payload.

#### 3.2.5 Customer balance

The current balance must be clearly displayed, including on the
dashboard and/or history page.

-   Read the balance belonging to the authenticated customer.
-   Display it in Rupiah.
-   A newly registered customer with no transactions starts at `Rp 0`.
-   Show recent balance movements if available.

#### 3.2.6 Customer profile

Provide a profile page reachable from the profile menu. The documented
functional requirements include viewing/updating profile information and
changing the password. The exact editable fields and validation rules
should follow the final account schema.

### 3.3 Authenticated staff pages

#### 3.3.1 Staff dashboard

**Purpose:** Summarize the operational performance of the single waste
bank.

**Required information:** - Total waste collected (weight). - Total
transaction/deposit value or income summary. - Current-period
operational metrics. - Weekly deposit-activity chart. -
Environmental-impact summary, only if its calculation is defined. -
Customer leaderboard/ranking. - Waste-category or most-collected-waste
ranking. - Quick access to transaction entry and price management.

The source UI describes cards for total collected waste, total income,
and environmental impact, plus charts and ranking tables. Some
labels/metric definitions in the source are incomplete; metric formulas
must be confirmed before they are treated as financial/accounting facts.

#### 3.3.2 Transaction management (`Transaksi`)

**Purpose:** Let staff record counter deposits and withdrawals.

The page includes: - Transaction-type selection: deposit or
withdrawal. - Customer lookup/selection. - Transaction entry form. -
Transaction list/history. - Search and filtering controls. - Summary
panel for relevant totals (e.g. total weight and current-period
earnings).

**Deposit workflow:** 1. Staff opens the transaction module and selects
**Setoran Sampah**. 2. Staff searches for and selects the customer. 3.
Staff selects one or more waste types. 4. Staff enters the measured
weight in kilograms for each waste type. 5. System retrieves the
applicable price per kilogram. 6. System calculates each line subtotal
and the total deposit value. 7. Staff reviews and saves the transaction.
8. System stores the transaction and its detail rows, then updates the
customer's balance.

**Calculation:**

`line_subtotal = weight_kg × price_per_kg_at_transaction`

`deposit_total = sum(line_subtotal for all transaction details)`

Store the price used at the time of the transaction so historical totals
do not change when the catalog price is edited later.

**Withdrawal workflow:** 1. Staff selects **Penarikan Tunai**. 2. Staff
selects the customer. 3. Staff enters the withdrawal amount and
destination details (bank/e-wallet name and account number, as described
in the data design). 4. System checks that the amount is positive and
does not exceed the available balance. 5. Staff reviews and
saves/processes the withdrawal. 6. System records the withdrawal and
updates the balance according to the confirmed withdrawal workflow.

**Validation and error behavior:** - Reject missing or malformed
required inputs. - Reject non-positive weights, amounts, and prices. -
Reject a withdrawal that exceeds the available balance. - Show a clear
error and preserve entered values where practical. - Do not update the
balance if the transaction fails. - Prevent duplicate submission from
creating duplicate transactions.

**Consistency requirement:** Transaction creation, detail creation, and
balance update must behave as one atomic operation. Either all relevant
records and balance changes succeed, or none do.

#### 3.3.3 Staff transaction history

**Purpose:** Provide accountability for each staff member's activity.

Display transactions recorded/processed by the currently authenticated
staff member, ordered chronologically. The documented table includes: -
Transaction number/identifier - Date - Waste type - Weight - Status -
Rupiah value

The staff history is filtered by the current staff ID. It is distinct
from the global operational report.

#### 3.3.4 Global deposit totals and reports

**Purpose:** Show aggregate activity across all customers of this one
waste bank.

**Required behavior:** - Aggregate total waste weight. - Aggregate
transaction/deposit values. - Display summary metrics and charts. -
Allow filtering by a date range, including weekly/monthly reporting. -
Validate that the start date is not later than the end date.

The global report must include all relevant customers and staff records
belonging to this waste bank, not just the currently logged-in staff
member.

#### 3.3.5 Waste catalog management

Staff can view and update waste categories and their purchase price per
kilogram.

-   Display category/type and current price.
-   Allow staff to edit a price.
-   Reject negative or non-numeric prices.
-   Save valid changes and reflect them in subsequent transactions and
    customer-facing catalog views.
-   Historical transactions must retain the price snapshot used when
    they were recorded.

#### 3.3.6 Staff profile and logout

The profile menu is opened from the profile/avatar control in the
top-right area. It shows the account identity and links to **Profil
Saya** and **Keluar**.

Logout behavior: 1. User selects logout. 2. System asks for
confirmation. 3. If confirmed, the active session is invalidated. 4.
User is redirected to the landing page. 5. If cancelled, the current
session remains active.

------------------------------------------------------------------------

## 4. Core Business Rules

### 4.1 Account and identity

-   Email is used as the login identifier.
-   Customer accounts are self-registered.
-   Staff accounts are provisioned by the waste bank.
-   Each account has a role that determines authorization and post-login
    routing.
-   Passwords must be stored as secure hashes, never as plaintext.
-   Multiple staff accounts share the same waste-bank operational data.

### 4.2 Waste catalog and pricing

-   Each waste type has a unique identifier and a price per kilogram.
-   Prices are denominated in Rupiah.
-   A valid price cannot be negative.
-   A transaction must preserve the price applied at the time of
    recording.
-   Catalog price changes affect future transactions, not historical
    transaction values.

### 4.3 Deposits

-   Only authorized staff can record a completed deposit.
-   A deposit belongs to one customer and is recorded by one staff
    member.
-   A deposit may contain multiple waste-detail rows.
-   Each detail row references one waste type and stores weight, price
    snapshot, and subtotal.
-   The deposit value is calculated by the system, not trusted from a
    client-submitted total.
-   Successful deposits increase the customer's balance by the
    transaction total.

### 4.4 Withdrawals

-   Withdrawals are recorded against a specific customer and processed
    by a staff member.
-   A withdrawal stores its amount and destination information.
-   Withdrawal amount must be greater than zero and cannot exceed the
    available balance.
-   Successful withdrawals decrease the customer's balance.
-   The exact lifecycle/status model (e.g. requested, approved, paid,
    rejected) is not fully defined in the source. Do not implement an
    asynchronous approval/payment lifecycle without confirming it.

### 4.5 Balance integrity

The balance is derived from successful financial activity:

`current_balance = total_successful_deposit_value - total_successful_withdrawal_value`

If the implementation stores a cached `Total_Saldo`, it must be updated
atomically with the corresponding transaction and periodically/reliably
reconcile with the transaction ledger. Never allow a transaction to
update the ledger without the balance, or the balance without the
ledger.

### 4.6 History and reporting

-   Customer history is scoped to the logged-in customer.
-   Staff activity history is scoped to the logged-in staff member.
-   Global reports aggregate the entire single-bank dataset.
-   Date filters must validate start/end order.
-   Transaction records should be ordered by transaction date/time,
    newest first by default unless the UI explicitly requires oldest
    first.

### 4.7 Ranking

The product requirements include a customer ranking/leaderboard,
including monthly ranking and a ranking of customers/waste categories.
The exact score, tie-breaking rules, and date boundaries are not defined
in the source. Keep ranking logic isolated/configurable until these
rules are approved.

------------------------------------------------------------------------

## 5. Data Model

The source design identifies the following core entities and
relationships. Field names below follow the source document's naming
where practical.

### 5.1 `User`

Customer account and balance.

  Field           Type (documented)   Description
  --------------- ------------------- ---------------------
  `ID_User`       INT(11), PK         Unique customer ID
  `Nama`          VARCHAR(100)        Full name
  `Alamat`        VARCHAR(255)        Customer address
  `Email`         VARCHAR(100)        Login/contact email
  `Password`      VARCHAR(255)        Password hash
  `Total_Saldo`   DECIMAL(15,2)       Current balance

The registration UI also mentions a phone number, but the documented
`User` table does not include a phone field. Confirm whether to add
`No_Telepon` before finalizing the schema.

### 5.2 `Pengurus`

Staff account.

  Field           Type (documented)   Description
  --------------- ------------------- --------------------------------
  `ID_Pengurus`   INT(11), PK         Unique staff ID
  `Nama`          VARCHAR(100)        Staff name
  `Email`         VARCHAR(100)        Login email
  `Password`      VARCHAR(255)        Password hash
  `Role`          VARCHAR(50)         Staff role, e.g. Admin/Petugas

### 5.3 `Sampah`

Waste type and current catalog price.

  Field            Type (documented)   Description
  ---------------- ------------------- -------------------------------
  `ID_Sampah`      INT(11), PK         Unique waste-type ID
  `Jenis_Sampah`   VARCHAR(100)        Waste type/category
  `Harga_Per_Kg`   DECIMAL(15,2)       Current purchase price per kg

### 5.4 `Transaksi`

Deposit transaction header.

  ------------------------------------------------------------------------
  Field                   Type (documented)        Description
  ----------------------- ------------------------ -----------------------
  `ID_Transaksi`          INT(11), PK              Unique transaction ID

  `ID_User`               INT(11), FK →            Customer who owns the
                          `User.ID_User`           deposit

  `ID_Pengurus`           INT(11), FK →            Staff member who
                          `Pengurus.ID_Pengurus`   records it

  `Tanggal`               DATETIME                 Transaction date/time
  ------------------------------------------------------------------------

The source schema describes `Transaksi` as the deposit transaction
header. Withdrawal is described separately in `Penarikan`.

### 5.5 `Detail_Transaksi`

Individual waste items within a deposit.

  ---------------------------------------------------------------------------
  Field                    Type (documented)          Description
  ------------------------ -------------------------- -----------------------
  `ID_Detail_Transaksi`    INT(11), PK                Unique detail ID

  `ID_Transaksi`           INT(11), FK →              Parent transaction
                           `Transaksi.ID_Transaksi`

  `ID_Sampah`              INT(11), FK →              Waste type
                           `Sampah.ID_Sampah`

  `Berat_Kg`               DECIMAL(10,2)              Measured weight

  `Harga_Saat_Transaksi`   DECIMAL(15,2)              Price per kg at
                                                      transaction time

  `Subtotal`               DECIMAL(15,2)              Weight × price snapshot
  ---------------------------------------------------------------------------

### 5.6 `Penarikan`

Customer balance withdrawal.

  ------------------------------------------------------------------------
  Field                   Type (documented)        Description
  ----------------------- ------------------------ -----------------------
  `ID_Penarikan`          INT(11), PK              Unique withdrawal ID

  `ID_User`               INT(11), FK →            Customer
                          `User.ID_User`           requesting/owning
                                                   withdrawal

  `ID_Pengurus`           INT(11), FK →            Staff member processing
                          `Pengurus.ID_Pengurus`   withdrawal

  `Jumlah_Penarikan`      DECIMAL(11) in source    Withdrawal amount

  `Tujuan_Bank`           VARCHAR(50)              Bank/e-wallet
                                                   destination

  `NoRek_Bank`            VARCHAR(30)              Destination account
                                                   number

  `Tanggal`               DATETIME                 Request/processing date
                                                   and time
  ------------------------------------------------------------------------

Use a decimal type with an explicit scale in the implementation (for
example, `DECIMAL(15,2)`) if fractional Rupiah values are supported;
confirm the intended precision. Account numbers must remain strings so
leading zeroes are preserved.

The source data model does not specify a withdrawal status field,
although the UI mentions statuses such as completed, processing, and
cancelled in transaction-history descriptions. Confirm the intended
lifecycle before adding status-driven behavior.

### 5.7 Entity relationships

  ------------------------------------------------------------------------
  Relationship                           Cardinality Meaning
  --------------------- ---------------------------- ---------------------
  User → Transaksi                               1:N A customer can have
                                                     many deposit
                                                     transactions

  Pengurus → Transaksi                           1:N A staff member can
                                                     record many deposits

  Transaksi →                                    1:N A deposit can contain
  Detail_Transaksi                                   multiple waste
                                                     details

  Sampah →                                       1:N A waste type can
  Detail_Transaksi                                   appear in many
                                                     transaction details

  User → Penarikan                               1:N A customer can have
                                                     many withdrawals

  Pengurus → Penarikan                           1:N A staff member can
                                                     process many
                                                     withdrawals
  ------------------------------------------------------------------------

------------------------------------------------------------------------

## 6. Functional Requirements

  -----------------------------------------------------------------------
  ID                      Requirement             Acceptance criteria
  ----------------------- ----------------------- -----------------------
  FR-001                  Customer registration   A visitor can create a
                                                  customer account using
                                                  the required
                                                  registration fields;
                                                  valid data is persisted
                                                  and can be used to log
                                                  in.

  FR-002                  Staff account           Staff accounts can
                          provisioning            exist without public
                                                  registration and are
                                                  assigned a staff role.

  FR-003                  Authentication and role Valid credentials
                          routing                 create an authenticated
                                                  session and route the
                                                  account to the correct
                                                  role-specific
                                                  dashboard. Invalid
                                                  credentials are
                                                  rejected with a clear
                                                  message.

  FR-004                  Session logout          Logout confirmation is
                                                  shown; confirming
                                                  invalidates the session
                                                  and returns to the
                                                  landing page;
                                                  cancelling keeps the
                                                  session active.

  FR-005                  Deposit recording       Authorized staff can
                                                  select a customer, add
                                                  waste types and
                                                  weights, review
                                                  calculated values, and
                                                  save a deposit.

  FR-006                  Withdrawal recording    Authorized staff can
                                                  record a withdrawal
                                                  only when the amount is
                                                  valid and does not
                                                  exceed the customer's
                                                  available balance.

  FR-007                  Global transaction      Staff can view
                          reporting               aggregate
                                                  deposits/withdrawals
                                                  and filter reports by a
                                                  valid date range.

  FR-008                  Customer balance        A customer can see
                                                  their current balance;
                                                  a new customer sees Rp
                                                  0.

  FR-009                  Customer transaction    A customer can view
                          history                 only their own
                                                  chronological deposit
                                                  and withdrawal records.

  FR-010                  Waste price catalog     Customers and staff can
                                                  view waste types and
                                                  current prices per kg;
                                                  staff can update
                                                  prices.

  FR-011                  Deposit value           The system calculates
                          calculation             each detail subtotal
                                                  and the deposit total
                                                  using weight and the
                                                  price applicable at
                                                  transaction time.

  FR-012                  Transaction persistence A successful
                          and balance update      transaction is stored
                                                  and the associated
                                                  balance is updated
                                                  consistently.

  FR-013                  Profile and password    Authenticated users can
                          management              view/update supported
                                                  profile fields and
                                                  change their password.

  FR-014                  Customer ranking        The system can display
                                                  customer rankings once
                                                  the ranking metric and
                                                  period rules are
                                                  defined.
  -----------------------------------------------------------------------

------------------------------------------------------------------------

## 7. Non-Functional Requirements

### 7.1 Performance

Pages and user actions should respond within a reasonable time so that
counter transactions and account monitoring are not disrupted. The
source does not define a numeric response-time target; establish one
through testing.

### 7.2 Efficiency and maintainability

Frontend code, backend logic, and database structures should be
organized and maintainable so they can be understood, corrected, and
extended.

### 7.3 Responsive design

The interface must adapt to desktop and mobile screen sizes. Core
customer and staff workflows must remain usable on smaller screens.

### 7.4 Usability

-   Use Indonesian for the interface.
-   Use clear navigation and role-appropriate menus.
-   Use understandable labels, validation messages, and empty states.
-   Make monetary values and units explicit (Rupiah, kg, Rupiah/kg).

### 7.5 Reliability and data consistency

-   Persisted transactions must be the source of truth for balances and
    history.
-   Transaction and balance updates must be consistent.
-   Failed operations must not leave partial financial records.
-   Historical values must remain stable when catalog prices change.

### 7.6 Security

The source calls for authentication and role separation. At minimum: -
Hash passwords securely. - Enforce authorization on protected backend
operations. - Scope customer data to the authenticated customer. -
Validate and sanitize input on the server. - Protect authenticated
sessions and invalidate them on logout. - Avoid exposing passwords or
sensitive account data in responses/logs.

These security controls are implementation requirements inferred as
necessary to fulfill the documented authentication, privacy, and
financial-integrity requirements.

------------------------------------------------------------------------

## 8. UX and Content Rules

-   The interface language is Indonesian.
-   Use consistent terminology across pages: **Setoran**, **Penarikan**,
    **Saldo**, **Jenis Sampah**, **Harga per Kg**, **Riwayat**, and
    **Pengurus**.
-   Show currency in Rupiah format (e.g. `Rp 20.000`) and weight in
    kilograms (e.g. `2,50 kg`).
-   Clearly distinguish customer-facing read-only views from staff
    management controls.
-   Provide loading, error, empty, and success states for data-driven
    pages.
-   Empty customer history should say that no transaction history exists
    yet.
-   A customer with no transactions should see a zero balance.
-   Forms should show field-level validation and prevent invalid
    financial submissions.
-   Use confirmation for logout and other destructive/financial actions
    where appropriate.

------------------------------------------------------------------------

## 9. Key User Flows

### 9.1 New customer registration and login

1.  Visitor opens the landing page.
2.  Visitor selects registration.
3.  Visitor enters the required customer details and confirms the
    password.
4.  System validates and creates the account.
5.  Customer logs in using email and password.
6.  System routes the customer to the customer dashboard.
7.  Dashboard shows the customer's balance (initially Rp 0) and relevant
    navigation.

### 9.2 Customer checks waste prices

1.  Customer logs in.
2.  Customer opens the waste-price catalog or deposit-information page.
3.  System displays available waste types and current prices per
    kilogram.
4.  Customer searches or browses the categories.

### 9.3 Staff records a deposit

1.  Staff logs in and opens Transactions.
2.  Staff chooses Deposit.
3.  Staff selects the customer.
4.  Staff adds one or more waste types and measured weights.
5.  System calculates line subtotals and total value.
6.  Staff reviews and confirms.
7.  System stores the header and detail rows and credits the customer's
    balance.
8.  Updated values appear in the customer's balance/history and
    staff/global reporting.

### 9.4 Staff records a withdrawal

1.  Staff opens Transactions and chooses Withdrawal.
2.  Staff selects the customer.
3.  Staff enters amount and destination details.
4.  System validates the amount against the available balance.
5.  Staff confirms the operation.
6.  System records the withdrawal and debits the balance.
7.  The withdrawal appears in the relevant history/report.

### 9.5 Staff updates a waste price

1.  Staff opens the price catalog.
2.  Staff selects a waste type and edits its price per kg.
3.  System validates that the price is numeric and non-negative.
4.  Staff saves the change.
5.  The catalog displays the new price.
6.  New deposits use the updated price; existing transaction details
    retain their saved price snapshot.

### 9.6 Staff reviews global reports

1.  Staff opens the global report/total deposit view.
2.  System aggregates data across the waste bank.
3.  Staff selects a reporting period.
4.  System validates the date range and refreshes totals/charts.
5.  Invalid date ranges produce a clear validation message.

------------------------------------------------------------------------

## 10. Error, Empty, and Edge Cases

-   Incorrect email/password: reject login and display an authentication
    error.
-   Missing registration fields: identify required fields and do not
    create the account.
-   Duplicate email: reject account creation with a clear message.
-   New customer without transactions: show Rp 0 and an empty-history
    message.
-   Customer has no history: show an empty state, not a broken/blank
    table.
-   No staff activity: show an empty staff-history state.
-   Deposit weight is missing, zero, negative, or malformed: reject the
    transaction.
-   Waste price is missing, negative, or non-numeric: reject the catalog
    update/transaction.
-   Withdrawal amount is zero, negative, malformed, or greater than
    balance: reject it.
-   Start date is after end date: reject the report filter.
-   Data fetch fails: show a useful error and allow retry.
-   Duplicate form submission: do not create duplicate financial
    transactions.
-   Unauthorized user requests another role's route or data: deny
    access.
-   Catalog price changes after a deposit: do not recalculate historical
    transaction subtotals.

------------------------------------------------------------------------

## 11. Reporting and Dashboard Metrics

The source describes the following dashboard/report concepts:

  -----------------------------------------------------------------------
  Metric                  Audience                Notes
  ----------------------- ----------------------- -----------------------
  Current customer        Customer                Derived from successful
  balance                                         deposits minus
                                                  successful withdrawals.

  Customer deposit        Customer                Personal transaction
  activity                                        data.

  Monthly customer        Customer/staff          Ranking formula is not
  ranking                                         specified.

  Total waste collected   Staff                   Aggregate weight across
                                                  the waste bank.

  Total                   Staff                   Exact accounting
  transaction/deposit                             definition should be
  value                                           confirmed.

  Weekly deposit activity Staff                   Chart grouped by
                                                  week/day as selected by
                                                  product design.

  Most-collected waste    Staff                   Aggregate weight by
  category                                        waste type.

  Customer leaderboard    Staff                   Ranking formula is not
                                                  specified.

  Environmental impact    Customer/staff          Formula and source data
                                                  are not specified; do
                                                  not fabricate.

  Staff-period deposit    Staff                   The design mentions
  summary                                         total weight and
                                                  current-month earnings.
                                                  Define whether this is
                                                  per staff member or
                                                  global before
                                                  implementation.
  -----------------------------------------------------------------------

------------------------------------------------------------------------

## 12. Acceptance Criteria --- End-to-End Product

The product is ready for functional acceptance when:

1.  A visitor can register as a customer and log in.
2.  Staff can log in using a provisioned staff account; public staff
    registration is unavailable.
3.  The correct dashboard and navigation are shown for each role.
4.  Customers can see only their own balance and transaction history.
5.  Customers and staff can view the current waste catalog.
6.  Staff can update a waste price, and the new price is used for future
    deposits.
7.  Staff can record a deposit containing one or more waste types.
8.  Deposit subtotals and total are calculated by the system using
    stored weight and price snapshots.
9.  A successful deposit increases the correct customer's balance
    exactly once.
10. Staff can record a withdrawal only when the amount is valid and
    within the customer's available balance.
11. A successful withdrawal decreases the correct customer's balance
    exactly once.
12. Failed transactions do not create partial records or change
    balances.
13. Customers can view their own deposit and withdrawal history.
14. Staff can view their own activity history and global waste-bank
    reports.
15. Global reports support date filtering and reject invalid date
    ranges.
16. Logout invalidates the active session.
17. The interface is usable on desktop and mobile.
18. All financial values, transaction records, and balance calculations
    remain consistent.

------------------------------------------------------------------------

## 13. Open Decisions and Source Ambiguities

The following points are not fully defined by the source document. They
must be resolved explicitly rather than silently assumed.

  ------------------------------------------------------------------------------------
  Topic                   What the source says              Decision needed
  ----------------------- --------------------------------- --------------------------
  Customer phone number   Registration UI requires a phone  Add `No_Telepon` to `User`
                          number, but the documented `User` or remove it from required
                          table does not contain one.       registration.

  Customer address        `Alamat` exists in the data       Decide whether address is
                          model; registration descriptions  required at registration
                          differ on whether it is           or editable later.
                          collected.

  Withdrawal lifecycle    UI text refers to statuses such   Define whether withdrawal
                          as                                is immediate staff
                          completed/processing/cancelled,   processing or a
                          but `Penarikan` has no status     request/approval/payment
                          field and the workflow is not     lifecycle; define statuses
                          fully specified.                  and balance-debit timing.

  Withdrawal precision    Source lists `DECIMAL(11)`        Confirm currency precision
                          without explicit scale.           and use a consistent
                                                            decimal definition.

  Deposit transaction     Some history UI descriptions      Decide whether deposits
  status                  mention statuses, but the deposit need statuses or are
                          schema has no status field.       always completed when
                                                            saved by staff.

  Ranking formula         Ranking is required, but scoring  Define metric, period,
                          criteria and tie-breaking are not ties, and whether ranking
                          specified.                        uses weight, value, or
                                                            another measure.

  Environmental impact    Dashboard design includes         Define an auditable
                          environmental-impact figures, but formula and data source,
                          no calculation is defined.        or omit the metric until
                                                            defined.

  Total income/revenue    Dashboard descriptions mention    Define each financial KPI
                          total income/pemasukan, but do    precisely.
                          not define whether this means
                          deposit value, withdrawal value,
                          or another measure.

  Staff summary metric    One interface description says    Confirm whether these
                          "Total Setoran Kamu" and          figures are per staff
                          "Penghasilan Bulan Ini"; other    member or global.
                          descriptions refer to global bank
                          performance.

  Price catalog           Editing prices is specified;      Define whether staff may
  management              create/deactivate/delete behavior add new waste types and
                          is not.                           archive obsolete ones.

  Password recovery       Login UI references a             Define recovery method or
                          forgot-password/help link, but no omit the link until
                          workflow is described.            supported.

  Profile fields          Profile update and password       Define editable fields and
                          change are required, but exact    validation.
                          editable fields are not listed.

  Currency terminology    The document alternates between   Use Rupiah as the
                          Rupiah balance and "EcoPoint".    financial source of truth
                                                            unless a separate point
                                                            system is explicitly
                                                            defined.

  Customer deposit page   A customer-facing "Setor Sampah"  Treat the customer page as
                          page is described, while the      information/preparation
                          actual transaction workflow is    only; do not imply
                          staff-operated at the physical    customers can
                          counter.                          self-finalize deposits
                                                            online.
  ------------------------------------------------------------------------------------

------------------------------------------------------------------------

## 14. Implementation Guidance

This PRD defines product behavior, not a mandatory technology stack.
Implementation may use the project's chosen frontend, backend, and
database technologies, provided all requirements above are met.

Recommended implementation boundaries:

-   **Authentication/authorization:** role-aware session or token
    handling; enforce access rules on the server.
-   **Customer domain:** registration, profile, balance, customer
    history.
-   **Waste catalog domain:** waste types and current prices.
-   **Deposit domain:** transaction header, detail rows, price
    snapshots, balance credit.
-   **Withdrawal domain:** withdrawal record, validation, balance debit,
    destination details.
-   **Reporting domain:** staff activity, aggregate metrics,
    date-filtered reports.
-   **Frontend:** public pages, customer application, staff application,
    responsive shared components.

Keep financial calculations in trusted backend/domain logic. The
frontend may preview calculations for usability, but the backend must
recalculate and validate every submitted transaction.

------------------------------------------------------------------------

## 15. Source Traceability

This PRD consolidates product requirements from the supplied project
document:

-   General product description, operating scope, and user roles: pages
    5--7.
-   Functional requirements and non-functional requirements: pages 7--9.
-   Use cases for login, dashboard, transactions, price catalog,
    balance, histories, reports, and logout: pages 11--28.
-   Data model, table fields, and relationships: pages 29--33.
-   Interface design descriptions: pages 34--42.
-   Implemented interface descriptions and screenshots: pages 43--50.

Member names, student identifiers, work assignments, and contribution
history are intentionally excluded. This document focuses only on the
website product.
