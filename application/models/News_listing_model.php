<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

class News_listing_model extends CI_Model
{
    function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    public function slugify($str)
    {
        $str = trim((string)$str);
        if ($str === '') return '';
        $str = mb_strtolower($str, 'UTF-8');
        $map = array(
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
            'đ'=>'d'
        );
        $str = strtr($str, $map);
        $str = preg_replace('/[^a-z0-9]+/', '-', $str);
        return trim($str, '-');
    }

    public function estimate_read_minutes($html)
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string)$html, ENT_QUOTES, 'UTF-8'))));
        if ($text === '') return 3;
        $words = count(preg_split('/\s+/', $text));
        return max(2, min(15, (int)ceil($words / 180)));
    }

    public function parse_tags($ctag_str)
    {
        $raw = trim((string)$ctag_str);
        if ($raw === '') return array();
        $parts = explode(',', $raw);
        $tags = array();
        $seen = array();
        foreach ($parts as $p) {
            $lbl = trim(ltrim(trim($p), '#'));
            if ($lbl === '') continue;
            $slg = $this->slugify($lbl);
            if ($slg !== '' && !isset($seen[$slg])) {
                $seen[$slg] = true;
                $tags[] = array('label' => $lbl, 'slug' => $slg);
            }
        }
        return $tags;
    }

    public function get_all_blog_posts()
    {
        $tbl_news = Fget_ap_table('tnews');
        $q = $this->db
            ->where('nstatus', 1)
            ->where_not_in('nid_cat_news', array(2, 3, 4, 5))
            ->order_by('cindex+0', 'ASC', false)
            ->order_by('ddate01', 'DESC')
            ->order_by('nid', 'DESC')
            ->get($tbl_news);
        return ($q && $q->num_rows() > 0) ? $q->result_array() : array();
    }

    public function get_categories($all_posts = array())
    {
        $tbl_module   = Fget_ap_table('tmodule');
        $tbl_cat_news = Fget_ap_table('tcat_news');
        $categories   = array();
        $cat_index    = array();

        // 1. Đọc từ base_tmodule (ccode = 'news_category')
        $mod_q = $this->db->where('ccode', 'news_category')->where('nstatus', 1)->order_by('cindex+0', 'ASC', false)->order_by('nid', 'ASC')->get($tbl_module);
        if ($mod_q && $mod_q->num_rows() > 0) {
            foreach ($mod_q->result_array() as $mc) {
                $lbl = trim((string)$mc['cmodule']);
                $slg = !empty($mc['ctag']) ? $this->slugify($mc['ctag']) : $this->slugify($lbl);
                if ($lbl !== '' && $slg !== '' && !isset($cat_index[$slg])) {
                    $cat_index[$slg] = true;
                    $categories[] = array(
                        'nid'      => (int)$mc['nid'],
                        'slug'     => $slg,
                        'label'    => $lbl,
                        'source'   => 'module',
                        'nid_cat'  => 0,
                        'keywords' => trim((string)(isset($mc['cnote']) ? $mc['cnote'] : '')),
                    );
                }
            }
        }

        // 2. Đọc thêm nhóm mở rộng từ base_tcat_news (nid NOT IN 1..5)
        $ec_q = $this->db->where('nstatus', 1)->where_not_in('nid', array(1, 2, 3, 4, 5))->order_by('cindex+0', 'ASC', false)->order_by('nid', 'ASC')->get($tbl_cat_news);
        if ($ec_q && $ec_q->num_rows() > 0) {
            foreach ($ec_q->result_array() as $ec) {
                $lbl = trim((string)$ec['ccat_news']);
                $slg = !empty($ec['ccode']) ? $this->slugify($ec['ccode']) : $this->slugify($lbl);
                if ($lbl !== '' && $slg !== '' && !isset($cat_index[$slg])) {
                    $cat_index[$slg] = true;
                    $categories[] = array(
                        'nid'      => (int)$ec['nid'],
                        'slug'     => $slg,
                        'label'    => $lbl,
                        'source'   => 'tcat_news',
                        'nid_cat'  => (int)$ec['nid'],
                        'keywords' => '',
                    );
                }
            }
        }

        // 3. Fallback 4 chuyên mục tiêu chuẩn theo thiết kế
        if (empty($categories)) {
            $defaults = array(
                array('slug' => 'huong-dan-thi-cong',     'label' => 'Hướng dẫn thi công',     'keywords' => 'hướng dẫn|huong dan|quy trình|quy trinh|bước|buoc|tự thi công|tu thi cong|cách bắn|cach ban|cách chà|cach cha|định mức|dinh muc|vệ sinh|ve sinh|bảo dưỡng|bao duong'),
                array('slug' => 'chon-keo-mau-ron',       'label' => 'Chọn keo & màu ron',     'keywords' => 'bảng màu|bang mau|chọn màu|chon mau|màu keo|mau keo|so sánh|so sanh|xi măng|xi mang|chọn keo|chon keo|trong nhà|ngoài trời|nên chọn'),
                array('slug' => 'kinh-nghiem-cong-trinh', 'label' => 'Kinh nghiệm công trình', 'keywords' => 'kinh nghiệm|kinh nghiem|công trình|cong trinh|nhà tắm|nha tam|hồ bơi|ho boi|nhà bếp|nha bep|chống thấm|chong tham|cải tạo|cai tao|chung cư'),
                array('slug' => 'tin-base',               'label' => 'Tin BASE',               'keywords' => 'phân phối|phan phoi|khai trương|thông báo|chính sách|đại lý|tin base'),
            );
            foreach ($defaults as $dc) {
                $cat_index[$dc['slug']] = true;
                $categories[] = array(
                    'nid'      => 0,
                    'slug'     => $dc['slug'],
                    'label'    => $dc['label'],
                    'source'   => 'default',
                    'nid_cat'  => 0,
                    'keywords' => $dc['keywords'],
                );
            }
        }

        return $categories;
    }

    public function find_category_by_slug($slug)
    {
        $slug = $this->slugify($slug);
        if ($slug === '') return null;
        $cats = $this->get_categories();
        foreach ($cats as $c) {
            if ($c['slug'] === $slug) {
                return $c;
            }
        }
        return null;
    }

    public function enrich_post($bp, $categories)
    {
        $matched_slugs = array();
        $primary_slug  = '';
        $primary_label = '';

        $parsed_tags = $this->parse_tags(isset($bp['ctag']) ? $bp['ctag'] : '');
        $tag_slugs   = array();
        foreach ($parsed_tags as $pt) {
            $tag_slugs[] = $pt['slug'];
        }

        // Lưu ý: cauthor có thể là tên tác giả hoặc tên chuyên mục ngắn
        $author_raw  = trim((string)(isset($bp['cauthor']) ? $bp['cauthor'] : ''));
        $author_slug = $this->slugify($author_raw);

        $haystack = mb_strtolower(
            trim($author_raw . ' ' . (isset($bp['ctag']) ? $bp['ctag'] : '') . ' ' . (isset($bp['ctitle']) ? $bp['ctitle'] : '') . ' ' . strip_tags((string)(isset($bp['cshort_content']) ? $bp['cshort_content'] : ''))),
            'UTF-8'
        );

        foreach ($categories as $nc) {
            $is_match = false;
            if ($nc['source'] === 'tcat_news' && (int)$bp['nid_cat_news'] === (int)$nc['nid_cat']) {
                $is_match = true;
            }
            if (!$is_match && $author_slug !== '' && ($author_slug === $nc['slug'])) {
                $is_match = true;
            }
            if (!$is_match && !empty($tag_slugs)) {
                foreach ($tag_slugs as $ts) {
                    if ($ts === $nc['slug']) {
                        $is_match = true;
                        break;
                    }
                }
            }
            if (!$is_match && !empty($nc['keywords'])) {
                $kw_pattern = str_replace(',', '|', $nc['keywords']);
                if (@preg_match('/' . $kw_pattern . '/u', $haystack)) {
                    $is_match = true;
                }
            }
            if ($is_match) {
                $matched_slugs[] = $nc['slug'];
                if ($primary_label === '') {
                    $primary_label = $nc['label'];
                    $primary_slug  = $nc['slug'];
                }
            }
        }

        if ($primary_label === '' && !empty($categories)) {
            $primary_label = $categories[0]['label'];
            $primary_slug  = $categories[0]['slug'];
        }

        $bp['matched_cat_slugs'] = $matched_slugs;
        $bp['display_cat_slug']  = $primary_slug;
        $bp['display_cat_label'] = $primary_label !== '' ? $primary_label : 'Cẩm nang ron gạch';
        $bp['parsed_tags']       = $parsed_tags;
        $bp['read_minutes']      = $this->estimate_read_minutes((isset($bp['ccontent']) ? $bp['ccontent'] : '') . ' ' . (isset($bp['cshort_content']) ? $bp['cshort_content'] : ''));

        return $bp;
    }

    public function get_listing_data($opts = array())
    {
        $cat_slug = isset($opts['cat']) ? $this->slugify($opts['cat']) : '';
        $tag_slug = isset($opts['tag']) ? $this->slugify($opts['tag']) : '';
        $search_q = isset($opts['q']) ? trim((string)$opts['q']) : '';
        $cur_page = isset($opts['page']) ? max(1, (int)$opts['page']) : 1;

        $all_posts  = $this->get_all_blog_posts();
        $categories = $this->get_categories($all_posts);

        $cat_counts = array();
        foreach ($categories as $c) {
            $cat_counts[$c['slug']] = 0;
        }
        $tag_map = array(); // slug => ['label' => ..., 'slug' => ..., 'count' => int]

        $enriched_posts = array();
        foreach ($all_posts as $bp) {
            $ep = $this->enrich_post($bp, $categories);
            foreach ($ep['matched_cat_slugs'] as $ms) {
                if (isset($cat_counts[$ms])) {
                    $cat_counts[$ms]++;
                }
            }
            foreach ($ep['parsed_tags'] as $pt) {
                if (!isset($tag_map[$pt['slug']])) {
                    $tag_map[$pt['slug']] = array('label' => $pt['label'], 'slug' => $pt['slug'], 'count' => 0);
                }
                $tag_map[$pt['slug']]['count']++;
            }
            $enriched_posts[] = $ep;
        }

        // Sắp xếp danh sách thẻ phổ biến giảm dần theo số bài
        $all_tags = array_values($tag_map);
        usort($all_tags, function($a, $b) {
            return $b['count'] - $a['count'];
        });

        // Xác định category / tag đang chọn
        $active_cat_obj = null;
        if ($cat_slug !== '') {
            foreach ($categories as $c) {
                if ($c['slug'] === $cat_slug) {
                    $active_cat_obj = $c;
                    break;
                }
            }
            if ($active_cat_obj === null) {
                $cat_slug = '';
            }
        }

        $active_tag_obj = null;
        if ($tag_slug !== '') {
            if (isset($tag_map[$tag_slug])) {
                $active_tag_obj = $tag_map[$tag_slug];
            } else {
                $active_tag_obj = array(
                    'slug'  => $tag_slug,
                    'label' => str_replace('-', ' ', $tag_slug),
                    'count' => 0,
                );
            }
        }

        // Lọc bài viết
        $q_lower = mb_strtolower($search_q, 'UTF-8');
        $filtered = array();
        foreach ($enriched_posts as $ep) {
            if ($cat_slug !== '' && !in_array($cat_slug, $ep['matched_cat_slugs'], true)) {
                continue;
            }
            if ($tag_slug !== '') {
                $has_t = false;
                foreach ($ep['parsed_tags'] as $pt) {
                    if ($pt['slug'] === $tag_slug) {
                        $has_t = true;
                        break;
                    }
                }
                if (!$has_t) continue;
            }
            if ($q_lower !== '') {
                $hay = mb_strtolower(
                    (isset($ep['ctitle']) ? $ep['ctitle'] : '') . ' ' .
                    strip_tags((string)(isset($ep['cshort_content']) ? $ep['cshort_content'] : '')) . ' ' .
                    (isset($ep['ctag']) ? $ep['ctag'] : ''),
                    'UTF-8'
                );
                if (strpos($hay, $q_lower) === false) {
                    continue;
                }
            }
            $filtered[] = $ep;
        }

        // Xác định URL gốc & Canonical trang 2+ trỏ về trang chính /{slug}
        if ($tag_slug !== '') {
            $base_page_url = base_url('tin-tuc/tag/' . $tag_slug);
            $listing_mode  = 'tag';
        } elseif ($cat_slug !== '') {
            $base_page_url = base_url('tin-tuc/' . $cat_slug);
            $listing_mode  = 'category';
        } else {
            $base_page_url = base_url('tin-tuc');
            $listing_mode  = 'all';
        }

        // Featured post trên trang 1 của /tin-tuc (khi không search và không ở trang tag)
        $featured_post = null;
        $list_pool = $filtered;
        if ($listing_mode === 'all' && $search_q === '' && $cur_page === 1 && count($filtered) >= 2) {
            $featured_post = array_shift($list_pool);
        }

        $total_filtered = count($filtered);
        $per_page       = 9;
        $total_pool     = count($list_pool);
        $total_pages    = max(1, (int)ceil($total_pool / $per_page));
        if ($cur_page > $total_pages) {
            $cur_page = $total_pages;
        }
        $offset      = ($cur_page - 1) * $per_page;
        $paged_posts = array_slice($list_pool, $offset, $per_page);

        return array(
            'listing_mode'       => $listing_mode,
            'base_page_url'      => $base_page_url,
            'canonical_base_url' => $base_page_url,
            'featured_post'      => $featured_post,
            'obj_news_list'      => $paged_posts,
            'total_row'          => $total_filtered,
            'total_all_news'     => count($enriched_posts),
            'total_page'         => $total_pages,
            'cur_page'           => $cur_page,
            'news_categories'    => $categories,
            'cat_counts'         => $cat_counts,
            'active_cat'         => $cat_slug,
            'active_cat_obj'     => $active_cat_obj,
            'all_tags'           => $all_tags,
            'active_tag'         => $tag_slug,
            'active_tag_obj'     => $active_tag_obj,
            'search_q'           => $search_q,
        );
    }

    public function get_related_by_tags($current_post, $limit = 3)
    {
        $all_posts  = $this->get_all_blog_posts();
        $categories = $this->get_categories($all_posts);
        $cur_nid    = !empty($current_post['nid']) ? (int)$current_post['nid'] : 0;
        $cur_enr    = $this->enrich_post($current_post, $categories);

        $cur_tag_slugs = array();
        foreach ($cur_enr['parsed_tags'] as $pt) {
            $cur_tag_slugs[] = $pt['slug'];
        }

        $scored = array();
        foreach ($all_posts as $bp) {
            if ((int)$bp['nid'] === $cur_nid) continue;
            $ep = $this->enrich_post($bp, $categories);
            $score = 0;
            // Ưu tiên cao nhất: trùng Tag
            if (!empty($cur_tag_slugs) && !empty($ep['parsed_tags'])) {
                foreach ($ep['parsed_tags'] as $pt) {
                    if (in_array($pt['slug'], $cur_tag_slugs, true)) {
                        $score += 10;
                    }
                }
            }
            // Ưu tiên thứ hai: cùng chuyên mục
            if (!empty($cur_enr['display_cat_slug']) && $ep['display_cat_slug'] === $cur_enr['display_cat_slug']) {
                $score += 3;
            }
            $ep['_rel_score'] = $score;
            $scored[] = $ep;
        }

        usort($scored, function($a, $b) {
            if ($a['_rel_score'] !== $b['_rel_score']) {
                return $b['_rel_score'] - $a['_rel_score'];
            }
            return (int)$b['nid'] - (int)$a['nid'];
        });

        return array_slice($scored, 0, $limit);
    }

    public function get_products_by_ids($ids_str, $limit = 2)
    {
        $ids_str = trim((string)$ids_str);
        if ($ids_str === '') return array();
        $ids = array();
        foreach (explode(',', $ids_str) as $part) {
            $id = (int)trim($part);
            if ($id > 0) $ids[] = $id;
        }
        if (empty($ids)) return array();
        $q = $this->db
            ->where_in('nid', $ids)
            ->where('nstatus', 1)
            ->limit($limit)
            ->get(Fget_ap_table('tproducts'));
        return ($q && $q->num_rows() > 0) ? $q->result_array() : array();
    }

    public function render_reusable_product_card($prod)
    {
        if (empty($prod) || empty($prod['cproducts'])) return '';
        $p_url = base_url('san-pham/' . $prod['ccode']);
        $p_img = '';
        if (!empty($prod['cimage_resize']) && file_exists(FCPATH . 'upload/images_product/resize_images/' . $prod['cimage_resize'])) {
            $p_img = base_url('upload/images_product/resize_images/' . $prod['cimage_resize']);
        } elseif (!empty($prod['cimage']) && file_exists(FCPATH . 'upload/images_product/full_images/' . $prod['cimage'])) {
            $p_img = base_url('upload/images_product/full_images/' . $prod['cimage']);
        }
        $p_desc = !empty($prod['cdescription']) ? trim(strip_tags(html_entity_decode((string)$prod['cdescription'], ENT_QUOTES, 'UTF-8'))) : 'Keo chà ron Epoxy chính hãng phân phối bởi BASE.';
        $p_desc = preg_replace('/\s+/', ' ', $p_desc);
        if (mb_strlen($p_desc, 'UTF-8') > 95) {
            $p_desc = mb_substr($p_desc, 0, 92, 'UTF-8') . '...';
        }
        $thumb_html = ($p_img !== '')
            ? '<img src="' . htmlspecialchars($p_img, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($prod['cproducts'], ENT_QUOTES, 'UTF-8') . '" loading="lazy">'
            : '<i class="fa-solid fa-box-open"></i>';

        return '<div class="basc-inline-prod-card">'
            . '<div class="basc-inline-prod-thumb">' . $thumb_html . '</div>'
            . '<div class="basc-inline-prod-info">'
            . '<span class="basc-inline-prod-eyebrow">VẬT TƯ DÙNG TRONG BÀI</span>'
            . '<strong>' . htmlspecialchars($prod['cproducts'], ENT_QUOTES, 'UTF-8') . '</strong>'
            . '<p>' . htmlspecialchars($p_desc, ENT_QUOTES, 'UTF-8') . '</p>'
            . '</div>'
            . '<a href="' . htmlspecialchars($p_url, ENT_QUOTES, 'UTF-8') . '" class="basc-inline-prod-btn">Xem sản phẩm</a>'
            . '</div>';
    }

    public function render_reusable_service_cta($title = '', $desc = '', $btn_text = '', $btn_url = '')
    {
        $t = $title !== '' ? $title : 'Không có thời gian tự làm?';
        $d = $desc !== '' ? $desc : 'Đội thợ BASE thi công trọn gói nhà tắm, sân thượng, hồ bơi – khảo sát tận nơi, nghiệm thu bằng thử nước.';
        $b = $btn_text !== '' ? $btn_text : 'Xem dịch vụ thi công';
        $u = $btn_url !== '' ? $btn_url : base_url('dich-vu');

        return '<div class="basc-inline-svc-cta">'
            . '<div class="basc-inline-svc-copy">'
            . '<strong>' . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . '</strong>'
            . '<p>' . htmlspecialchars($d, ENT_QUOTES, 'UTF-8') . '</p>'
            . '</div>'
            . '<a href="' . htmlspecialchars($u, ENT_QUOTES, 'UTF-8') . '" class="basc-inline-svc-btn">' . htmlspecialchars($b, ENT_QUOTES, 'UTF-8') . '</a>'
            . '</div>';
    }

    public function process_article_shortcodes($html)
    {
        $self = $this;
        // 1. [product id="1"] hoặc [san_pham id="1"]
        $html = preg_replace_callback('/\[(?:product|san_pham)\s+id=["\']?(\d+)["\']?\s*\]/i', function($m) use ($self) {
            $prods = $self->get_products_by_ids($m[1], 1);
            return !empty($prods[0]) ? $self->render_reusable_product_card($prods[0]) : '';
        }, $html);

        // 2. [service_cta] hoặc [dich_vu_cta]
        $html = preg_replace_callback('/\[(?:service_cta|dich_vu_cta)(?:\s+title=["\']([^"\']*)["\'])?(?:\s+desc=["\']([^"\']*)["\'])?\s*\]/i', function($m) use ($self) {
            $t = isset($m[1]) ? $m[1] : '';
            $d = isset($m[2]) ? $m[2] : '';
            return $self->render_reusable_service_cta($t, $d);
        }, $html);

        // 3. [tip title="..."]...[/tip]
        $html = preg_replace_callback('/\[tip(?:\s+title=["\']([^"\']*)["\'])?\](.*?)\[\/tip\]/is', function($m) {
            $t = (!empty($m[1])) ? trim($m[1]) : 'Mẹo từ thợ BASE';
            $body = trim($m[2]);
            return '<div class="basc-inline-tip-box">'
                . '<div class="basc-inline-tip-head"><i class="fa-solid fa-lightbulb"></i> ' . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . '</div>'
                . '<div class="basc-inline-tip-body">' . $body . '</div>'
                . '</div>';
        }, $html);

        return $html;
    }
}
