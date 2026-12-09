# Preparing a model to use the page builder

Your model should use the `HasBuilds` trait. You **do not** need to add any fields to your model to store the page builder's content. It will create its own table to deal with that.

```php
namespace App\Models;

use Senses\Builder\HasBuilds;

class Page extends Model {
    use HasBuilds;
}
```

## Saving

After you save your model, you should save the builds associated with it.

```php
$page = new Page();
$page->title = $request->title;

$page->save();
                                              // slot
$page->buildContent($request->get('content'), 'default');
```

The `buildContent` method will _upsert_ (update or insert) the build into the database, building the HTML content as it goes.
