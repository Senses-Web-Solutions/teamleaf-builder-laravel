<?php

namespace Senses\Builder;

class Builder 
{
    protected $_build;

    public function __construct(Build $build) 
    {
        $this->_build = $build;
    }

    public function build()
    {
        $content = '';


        foreach ($this->_build->content as $block) 
        {
            $blockPath = resource_path("views/components/blocks/" . str_replace('.', '/', $block['name']) . ".blade.php");

            if(file_exists($blockPath)) 
            {
                $content .= view("components.blocks.{$block['name']}", ['content' => $block['content']])->render();
            }
        }

        return $content;
    }

    public static function buildContent(array $content)
    {
        $contentString = '';

        foreach ($content as $block) 
        {
            $blockPath = resource_path("views/components/blocks/" . str_replace('.', '/', $block['name']) . ".blade.php");

            if(file_exists($blockPath)) 
            {
                $contentString .= view("components.blocks.{$block['name']}", ['content' => $block['content']])->render();
            }
        }

        return $contentString;
    }

}