# Creating a (render) block

The blade blocks you create are used for rendering a page only. They must match the unique `name` of your js block as you defined with the `defineBlock` function.

## Storage

The builder will look inside `resources/views/components/blocks` for your blocks. Dots in the block's name will be treated like folders, as you'd expect if you were using the `view` function.

For example, `senses.builder.h1` would be stored in `resources/views/components/blocks/senses/builder/h1.blade.php`.

## Data

Your block will be given the `$content` object as an associative array. Any data fed into content from the editor will be available in this array.

```html
<h1 class="text-2xl">{{ $content['text'] }}</h1>
```