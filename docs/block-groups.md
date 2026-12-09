# Block Groups

Block groups are a pre-defined set of blocks (like a template) that you can drag into the canvas to speed up page creation. 

The package provides a `Senses\Builder\BlockGroup` model which you can use to create block groups.

Build the block group as you would build a page and save it to the block_groups table.

**CRUD Not Provided**: You'll have to implement your own CRUD routes for the BlockGroup. This will allow you to specify your own validation and permission checking.

The `Shark` builder theme will allow you to pass in Block Group models for use.

As per frontend blocks, names must be unique.