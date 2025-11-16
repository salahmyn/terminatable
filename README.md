# Terminatable

[![Latest Version](https://img.shields.io/packagist/v/salahmyn/terminatable.svg)](https://packagist.org/packages/salahmyn/terminatable)
[![PHP Version](https://img.shields.io/packagist/php-v/salahmyn/terminatable.svg)](https://packagist.org/packages/salahmyn/terminatable)
[![Laravel Version](https://img.shields.io/badge/Laravel-12.x-red.svg)](https://laravel.com)
[![License](https://img.shields.io/packagist/l/salahmyn/terminatable.svg)](https://packagist.org/packages/salahmyn/terminatable)

A modern Laravel package for managing time-based records with archiving capabilities. Perfect for tracking historical data, versioning, and implementing temporal database patterns.

## Features

- **Modern PHP 8.3+** - Utilizes latest PHP features including typed properties, union types, and strict typing
- **Laravel 12 Support** - Fully compatible with the latest Laravel version
- **Temporal Data Management** - Track records with start and end dates
- **Flexible Date Fields** - Customize field names per model
- **Rich Query Scopes** - Filter current, archived, and time-specific records
- **Type-Safe** - Full type hints and return types throughout
- **Well Documented** - Comprehensive documentation and examples

## Requirements

- PHP 8.3 or higher
- Laravel 12.0 or higher

## Installation

Install the package via Composer:

```bash
composer require salahmyn/terminatable
```

The service provider will be automatically registered.

### Publish Configuration (Optional)

```bash
php artisan vendor:publish --tag=terminatable-config
```

## Usage

### Basic Setup

Add the `Terminatable` trait to your Eloquent model and ensure your database table has the required date columns:

```php
use Illuminate\Database\Eloquent\Model;
use Salahmyn\Terminatable\Terminatable;

class Subscription extends Model
{
    use Terminatable;

    protected $fillable = ['user_id', 'plan', 'started_at', 'ended_at'];
}
```

### Database Migration

Create a migration with the required fields:

```php
Schema::create('subscriptions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id');
    $table->string('plan');
    $table->timestamp('started_at')->nullable();
    $table->timestamp('ended_at')->nullable();
    $table->timestamps();
});
```

### Custom Field Names

Override the default field names in your model:

```php
class Subscription extends Model
{
    use Terminatable;

    protected $starting_date_field = 'active_from';
    protected $ending_date_field = 'active_until';
}
```

## Available Methods

### Instance Methods

#### `terminate(?Carbon|string $date = null): bool`

Terminate the current record at a specific date (defaults to now):

```php
$subscription = Subscription::find(1);
$subscription->terminate(); // Terminates now
$subscription->terminate('2024-12-31'); // Terminates at specific date
```

#### `terminateAndCreate(array $attributes = [], ?Carbon|string $date = null): static`

Terminate current record and create a new one:

```php
$currentSubscription->terminateAndCreate([
    'plan' => 'premium',
    'user_id' => $user->id,
]);
```

#### `isActive(): bool`

Check if the record is currently active:

```php
if ($subscription->isActive()) {
    // Record is active
}
```

#### `isArchived(): bool`

Check if the record is archived:

```php
if ($subscription->isArchived()) {
    // Record is archived
}
```

#### `wasActiveAt(?Carbon|string $date = null): bool`

Check if record was active at a specific date:

```php
if ($subscription->wasActiveAt('2024-01-15')) {
    // Was active on that date
}
```

### Static Methods

#### `current(): ?static`

Get the first current active record:

```php
$activeSubscription = Subscription::current();
```

#### `archive(): Collection`

Get all archived records:

```php
$oldSubscriptions = Subscription::archive();
```

### Query Scopes

#### `currentRecords()`

Get only current/active records:

```php
$activeSubscriptions = Subscription::currentRecords()->get();
```

#### `archived()`

Get only archived records:

```php
$archivedSubscriptions = Subscription::archived()->get();
```

#### `activeAt(?Carbon|string $date = null)`

Get records that were active at a specific date:

```php
// Records active on a specific date
$subscriptions = Subscription::activeAt('2024-01-01')->get();

// Records active right now
$subscriptions = Subscription::activeAt()->get();
```

#### `withoutArchived()`

Exclude archived records (alias for `currentRecords`):

```php
$activeOnly = Subscription::withoutArchived()->get();
```

#### `onlyArchived()`

Include only archived records (alias for `archived`):

```php
$archivedOnly = Subscription::onlyArchived()->get();
```

## Real-World Examples

### Subscription Management

```php
use Salahmyn\Terminatable\Terminatable;

class Subscription extends Model
{
    use Terminatable;

    public function upgrade(string $newPlan): self
    {
        return $this->terminateAndCreate([
            'user_id' => $this->user_id,
            'plan' => $newPlan,
        ]);
    }

    public function cancel(): bool
    {
        return $this->terminate();
    }
}

// Usage
$subscription = Subscription::current();
$newSubscription = $subscription->upgrade('premium');
```

### Employee Position Tracking

```php
class Position extends Model
{
    use Terminatable;

    protected $starting_date_field = 'effective_from';
    protected $ending_date_field = 'effective_until';

    public function promote(string $newTitle, float $newSalary): self
    {
        return $this->terminateAndCreate([
            'employee_id' => $this->employee_id,
            'title' => $newTitle,
            'salary' => $newSalary,
        ]);
    }
}

// Get employee's current position
$currentPosition = Position::where('employee_id', $employeeId)
    ->currentRecords()
    ->first();

// Get all positions employee has held
$positionHistory = Position::where('employee_id', $employeeId)
    ->orderBy('started_at')
    ->get();
```

### Price History

```php
class ProductPrice extends Model
{
    use Terminatable;

    public function updatePrice(float $newPrice): self
    {
        return $this->terminateAndCreate([
            'product_id' => $this->product_id,
            'price' => $newPrice,
        ]);
    }
}

// Get current price
$currentPrice = ProductPrice::where('product_id', $productId)
    ->currentRecords()
    ->first();

// Get price at specific date
$historicalPrice = ProductPrice::where('product_id', $productId)
    ->activeAt('2024-01-01')
    ->first();
```

## Configuration

The package can be configured via the `config/terminatable.php` file:

```php
return [
    // Default field names
    'starting_field' => 'started_at',
    'ending_field' => 'ended_at',

    // Automatic date casting
    'auto_cast_dates' => true,

    // Exclude archived records by default (like soft deletes)
    'exclude_archived_by_default' => false,
];
```

## Testing

This package uses [Pest PHP](https://pestphp.com/) for testing with 100% code coverage.

Run the test suite:

```bash
composer test
```

Run tests with coverage report:

```bash
composer test:coverage
```

The test suite includes:
- **Feature Tests**: Comprehensive testing of the Terminatable trait and all its methods
- **Unit Tests**: Exception handling and edge cases
- **Integration Tests**: Service provider configuration and registration

All tests are written using Pest's expressive syntax with multiple test cases covering:
- Default and custom field names
- Query scopes (current, archived, activeAt)
- Instance methods (terminate, isActive, isArchived, wasActiveAt)
- Static methods (current, archive)
- Advanced features (terminateAndCreate)
- Date handling with Carbon instances and string dates

## Code Style

This package uses Laravel Pint for code formatting:

```bash
composer format
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## Security

If you discover any security-related issues, please email salahmyn@gmail.com instead of using the issue tracker.

## Credits

- [Salah Al-Nawah](https://github.com/salahmyn)

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
