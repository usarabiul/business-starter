<?php

namespace App\Support;

use App\Models\Attribute;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Post;
use App\Models\PostAttribute;
use App\Models\PostExtra;
use Illuminate\Support\Str;

// Demo content helpers for packages/<name>/install.php. Every method is safe to run again (found by slug / name).
class PackageDemo
{
    // copy an image of the package (packages/<name>/demo/<file>) into public/medies/demo and attach it
    public static function image($file, $srcType, $srcId, $use = 1)
    {
        if (!$file) return null;
        $from = Package::path(null, 'demo/'.$file);
        if (!is_file($from)) return null;

        $dir = public_path('medies/demo');
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $name = Package::name().'-'.basename($file);
        copy($from, $dir.'/'.$name);

        $media = $use == 3 ? null : Media::where('src_type', $srcType)->where('src_id', $srcId)->where('use_Of_file', $use)->first();
        if ($use == 3 && Media::where('src_type', $srcType)->where('src_id', $srcId)->where('use_Of_file', 3)->where('file_rename', $name)->exists()) {
            return null;
        }
        $media = $media ?: new Media();
        $media->src_type = $srcType;
        $media->src_id = $srcId;
        $media->use_Of_file = $use;
        $media->file_type = 1;
        $media->file_name = basename($file);
        $media->file_rename = $name;
        $media->alt_text = pathinfo($file, PATHINFO_FILENAME);
        $media->file_url = 'medies/demo/'.$name;
        $media->file_path = 'medies/demo';
        $media->mine_type = str_ends_with($file, '.svg') ? 'image/svg+xml' : 'image/jpeg';
        $media->addedby_id = 1;
        $media->save();
        return $media;
    }

    // term of a package (attributes.type = term id)
    public static function term($type, $name, array $data = [])
    {
        $slug = Str::slug($name);
        $term = Attribute::where('type', $type)->where('slug', $slug)->first() ?: new Attribute();
        $term->type = $type;
        $term->name = $name;
        $term->slug = $slug;
        $term->description = $data['description'] ?? $term->description;
        $term->parent_id = $data['parent_id'] ?? null;
        $term->featured = $data['featured'] ?? false;
        $term->status = 'active';
        $term->addedby_id = 1;
        $term->save();
        if (!empty($data['image'])) self::image($data['image'], 3, $term->id, 1);
        if (!empty($data['banner'])) self::image($data['banner'], 3, $term->id, 2);
        return $term;
    }

    // blog category (6) / tag (7)
    public static function blogTerm($name, $type = 6)
    {
        return self::term($type, $name);
    }

    // post / page / package content. $data: name, short, description, meta[], terms[] (ids), image, banner, gallery[], featured, template, date, view, author
    public static function post($type, array $data)
    {
        $slug = $data['slug'] ?? Str::slug($data['name']);
        $post = Post::where('type', $type)->where('slug', $slug)->first() ?: new Post();
        $post->type = $type;
        $post->name = $data['name'];
        $post->slug = $slug;
        $post->short_description = $data['short'] ?? null;
        $post->description = $data['description'] ?? null;
        $post->template = $data['template'] ?? null;
        $post->featured = $data['featured'] ?? false;
        $post->status = $data['status'] ?? 'active';
        $post->view = $data['view'] ?? $post->view ?? 0;
        $post->addedby_id = $data['author'] ?? 1;
        $post->created_at = $data['date'] ?? $post->created_at ?? now();
        $post->save();

        foreach ($data['meta'] ?? [] as $key => $value) {
            $row = PostExtra::where('type', 2)->where('src_id', $post->id)->where('name', $key)->first() ?: new PostExtra();
            $row->type = 2;
            $row->src_id = $post->id;
            $row->name = $key;
            $row->description = $value;
            $row->status = 'active';
            $row->addedby_id = 1;
            $row->save();
        }

        // package terms (post_attributes type 3), blog categories (1) / tags (2)
        foreach (['terms' => 3, 'categories' => 1, 'tags' => 2] as $key => $linkType) {
            foreach ($data[$key] ?? [] as $i => $termId) {
                $link = PostAttribute::where('type', $linkType)->where('src_id', $post->id)->where('reff_id', $termId)->first() ?: new PostAttribute();
                $link->type = $linkType;
                $link->src_id = $post->id;
                $link->reff_id = $termId;
                $link->drag = $i;
                $link->status = 'active';
                $link->save();
            }
        }

        if (!empty($data['image'])) self::image($data['image'], 1, $post->id, 1);
        if (!empty($data['banner'])) self::image($data['banner'], 1, $post->id, 2);
        foreach ($data['gallery'] ?? [] as $file) self::image($file, 1, $post->id, 3);

        return $post;
    }

    public static function page($name, $template = null, $description = null, $short = null)
    {
        return self::post(0, ['name' => $name, 'template' => $template, 'description' => $description, 'short' => $short]);
    }

    // menu at a location ('Header Menus', 'Footer Two', 'Footer Three'). $items: [label => url] or [label => [url, [children]]]
    public static function menu($location, $name, array $items)
    {
        $menu = Attribute::where('type', 8)->whereNull('parent_id')->where('location', $location)->first() ?: new Attribute();
        $menu->type = 8;
        $menu->name = $name;
        $menu->location = $location;
        $menu->status = 'active';
        $menu->addedby_id = 1;
        $menu->save();

        // fresh items every install
        $old = Attribute::where('type', 8)->where('category_id', $menu->id)->pluck('id');
        Attribute::where('type', 8)->whereIn('id', $old)->delete();

        $add = function ($items, $parentId) use (&$add, $menu) {
            $i = 0;
            foreach ($items as $label => $link) {
                [$url, $children] = is_array($link) ? $link : [$link, []];
                $item = new Attribute();
                $item->type = 8;
                $item->parent_id = $parentId;
                $item->category_id = $menu->id;
                $item->name = $label;
                $item->slug = $url;
                $item->menu_type = 0;
                $item->view = $i++;
                $item->status = 'active';
                $item->addedby_id = 1;
                $item->save();
                if ($children) $add($children, $item->id);
            }
        };
        $add($items, $menu->id);
        return $menu;
    }

    // slider (attributes type 1) at a location with slides (child attributes)
    public static function slider($location, array $slides)
    {
        $slider = Attribute::where('type', 1)->whereNull('parent_id')->where('location', $location)->first() ?: new Attribute();
        $slider->type = 1;
        $slider->name = $location;
        $slider->location = $location;
        $slider->status = 'active';
        $slider->addedby_id = 1;
        $slider->save();
        Attribute::where('type', 1)->where('parent_id', $slider->id)->delete();
        foreach ($slides as $i => $s) {
            $slide = new Attribute();
            $slide->type = 1;
            $slide->parent_id = $slider->id;
            $slide->name = $s['title'];
            $slide->description = $s['text'] ?? null;
            $slide->seo_title = $s['button'] ?? null;
            $slide->seo_description = $s['link'] ?? null;
            $slide->slug = Str::slug($s['title']).'-'.$i;
            $slide->view = $i;
            $slide->status = 'active';
            $slide->addedby_id = 1;
            $slide->save();
            if (!empty($s['image'])) self::image($s['image'], 3, $slide->id, 1);
        }
        return $slider;
    }

    // admin role with permissions ['posts' => ['list','add'], ...]
    public static function role($name, array $permissions)
    {
        $role = Permission::where('name', $name)->first() ?: new Permission();
        $role->name = $name;
        $json = [];
        foreach ($permissions as $module => $actions) {
            foreach ($actions as $action) $json[$module][$action] = 'on';
        }
        $role->permission = $json; // model accessor writes the "permissions" column
        $role->status = 'active';
        $role->addedby_id = 1;
        $role->save();
        return $role;
    }

    // demo login (customer, or admin with a role)
    public static function user($name, $email, $password, $roleId = null)
    {
        $user = \App\Models\User::where('email', $email)->first() ?: new \App\Models\User();
        $user->name = $name;
        $user->email = $email;
        $user->password = \Illuminate\Support\Facades\Hash::make($password);
        $user->password_show = $password;
        $user->email_verified_at = now();
        $user->admin = $roleId ? true : false;
        $user->customer = $roleId ? false : true;
        $user->permission_id = $roleId;
        $user->status = 1;
        $user->save();
        return $user;
    }

    // Apps Setting keys (title, subtitle, mobile, email, address ...)
    public static function settings(array $values)
    {
        general()->fill($values)->save();
    }

    // simple SVG picture for demo content (no stock photos needed)
    public static function svg($file, $title, $from = '#2563eb', $to = '#1e3a8a', $icon = '')
    {
        $dir = Package::path(null, 'demo');
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $title = htmlspecialchars($title, ENT_XML1);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="520" viewBox="0 0 800 520">'
            .'<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="'.$from.'"/><stop offset="1" stop-color="'.$to.'"/></linearGradient></defs>'
            .'<rect width="800" height="520" fill="url(#g)"/>'
            .'<circle cx="680" cy="90" r="160" fill="#fff" opacity=".08"/><circle cx="90" cy="470" r="200" fill="#fff" opacity=".06"/>'
            .($icon ? '<text x="400" y="250" font-size="120" text-anchor="middle" fill="#fff" opacity=".9" font-family="Segoe UI Emoji, Apple Color Emoji, sans-serif">'.$icon.'</text>' : '')
            .'<text x="400" y="'.($icon ? 350 : 280).'" font-size="38" font-weight="700" text-anchor="middle" fill="#fff" font-family="Segoe UI, Arial, sans-serif">'.$title.'</text>'
            .'</svg>';
        file_put_contents($dir.'/'.$file, $svg);
        return $file;
    }
}
