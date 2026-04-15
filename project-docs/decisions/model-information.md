# Model Information

Reference for new models: ULIDs and soft deletes with pruning.

---

## New model checklist

**Migration:** `ulid('id')->primary()`, `foreignUlid('...')->constrained()`, `softDeletes()`.  
**Model:** `HasUlids`, `SoftDeletes`, `Prunable`; implement `prunable()` (and optionally `pruning()` for cleanup).  
**Gotcha:** Use `foreignUlid()` for FKs to ULID models, not `foreignId()` or `unsignedBigInteger()`.

---

## Example

**Migration:**

```php
Schema::create('posts', function (Blueprint $table) {
    $table->ulid('id')->primary();
    $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
    $table->string('title');
    $table->softDeletes();
    $table->timestamps();
});
```

**Model:**

```php
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use HasFactory, HasUlids, Prunable, SoftDeletes;

    public function prunable(): Builder
    {
        $days = config('app.prune.soft_deleted_after_days', 30);
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays($days));
    }

    protected function pruning(): void
    {
        // Log, revoke tokens, delete related files, etc.
    }
}
```

**Config:** `.env` → `MODEL_PRUNE_SOFT_DELETED_AFTER_DAYS=30`. Implement `pruning()` for cleanup before permanent delete. For pivots, use `foreignUlid()` for both FKs. For polymorphic relations, use `ulidMorphs('commentable')`.
