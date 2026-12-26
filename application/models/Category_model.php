<?php 
class Category_model extends CI_Model
{	
	protected $table = 'tbl_categories';
	public function __construct()
	{
		parent::__construct();
		$this->load->model('site_refresh_model');
		// Catalogue updates roll back on failure. Keep serving the prior data,
		// including admin and payment callbacks; the admin header shows a warning.
		$this->site_refresh_model->initialize();
	}

	public function get_shop_collections()
	{
		return $this->db->where('status', '1')->where('home_display', 1)
			->where_in('url_slug', array('bamboo', 'seamless', 'cotton', 'combo', 'teen', 'sports'))
			->order_by("FIELD(url_slug, 'bamboo', 'seamless', 'cotton', 'combo', 'teen', 'sports')", '', FALSE)
			->get($this->table)->result();
	}

	public function content_image($folder, $filename)
	{
		$filename = basename((string) $filename);
		if (strpos($filename, 'dx-') === 0 && is_file(FCPATH . 'assets/front/media/' . $filename)) {
			return base_url('assets/front/media/' . $filename);
		}
		return base_url('uploads/' . $folder . '/' . $filename);
	}

	public function storefront_url($link)
	{
		$link = is_string($link) ? trim($link) : '';
		if ($link === '') { return base_url('shop'); }
		if (preg_match('~^https?://~i', $link) && filter_var($link, FILTER_VALIDATE_URL)) { return $link; }
		if (preg_match('~^[a-z][a-z0-9+.-]*:|^//~i', $link)) { return base_url('shop'); }
		$path = ltrim($link, '/');
		// Slider links historically stored bare slugs while the menu used .html.
		// Use the same public collection route and retain optional filters/anchors.
		return base_url(preg_replace('~^(bamboo|seamless|cotton|combo|teen|sports)/?(?=[?#]|$)~', '$1.html', $path));
	}
	/*start forum category model*/
	public function get_category_by_urlslug($key)
	{
		// Both callers are the public category page, which redirects to 404 on
		// an empty result. Without this a collection switched off in admin kept
		// serving a live, indexable page - the same hole get_product_by_urlslug
		// had. Admin edits categories by id, so nothing there is affected.
		$this->db->where('url_slug',$key);
		$this->db->where('status','1');
		return $this->db->get($this->table)->result();
	}
	
	public function save_category($data)
	{
		$this->db->insert($this->table,$data);


	}


	public function get_all_category()
	{
		return $this->db->get($this->table)->result();
	}
	public function get_all_category_by_limit($total , $start)
	{
	    $this->db->limit($total , $start) ; 
		return $this->db->get($this->table)->result();
	}
	public function get_category_by_id($id)
	{
	   
		$this->db->where('id',$id);
		return $this->db->get('tbl_categories')->result();
	}
	public function update_category_by_id($id,$data)
	{
		$this->db->where('id',$id);
		$this->db->update($this->table,$data);
	}
	public function get_all_active_category()
	{
		$this->db->where('status',1);
		return $this->db->get($this->table)->result();
	}
	
	public function get_category_by_parent($id)
	{
		$this->db->where('home_display','1');
		$this->db->where('status','1');
		$this->db->where('parent_id',$id);
		return $this->db->get($this->table)->result();
	}
	public function get_home_category_by_parent($id)
	{
		$this->db->where('home_display','1');
		$this->db->where('status','1');
		$this->db->where('parent_id',$id);
		return $this->db->get($this->table)->result();
	}
	public function get_category_by_parent_menu($id)
	{

		$this->db->where('status','1');
		$this->db->where('parent_id',$id);
		return $this->db->get($this->table)->result();
	}


	public function get_all_child_category_by_parent_id($parent_id)
	{
		
		$this->db->select('id');
		$this->db->where('status','1');
		$this->db->where('parent_id',$parent_id);
		$query_data =$total_array = $this->db->get($this->table)->result();
		if(count($query_data)>0)
		{		
			foreach($query_data as $data)
			{
				$child = $this->check_child_category($data->id);
				if(count($child))
				{
				  $new_array = $this->get_all_child_category_by_parent_id($data->id);
				  $total_array = array_merge($new_array,$total_array); 
				}
			
			}					
		}
		
		return $total_array ; 
		
	}
	
	
	function get_all_child_category_with_count_product($parent_id)
	{
		$this->db->select('category.id, category.title, category.url_slug, count(product.id) as products');
		$this->db->from($this->table.' as category');
		$this->db->join('tbl_products as product','product.cat_id = category.id','left');
		$this->db->group_by('category.id');
		$this->db->where('category.parent_id',$parent_id);
		return $this->db->get()->result();
	}

	public function get_all_child_category($parent_id,$level =0)
	{
		$this->db->where('parent_id',$parent_id);
		$query_data = $this->db->get($this->table)->result();
		
		if(count($query_data)>0)
		{		
			$level++;
			foreach($query_data as $data)
			{
				echo '<option value="'.$data->id.'">';
				echo str_repeat('--',$level-1).' '.$data->title;
				$child = $this->check_child_category($data->id);
				if(count($child))
				{
					$this->get_all_child_category($data->id,$level);
				}
				echo '</option>';
			}					
		}	
	}
	
	public function get_all_child_category_for_admin($parent_id,$level =0)
	{   $cat_data = array();
		$this->db->where('id',$parent_id);
		$query_data = $this->db->get($this->table)->result();
		if(count($query_data)>0)
		{	
			$level++;			
			$oprator = ($level!=1)?' <strong> / </strong> ':'';
			array_push($cat_data,$query_data[0]->title);
			array_push($cat_data,$this->get_all_child_category_for_admin($query_data[0]->parent_id,$level));								
		}
		return $cat_data;
	}

    public function get_category_by_sub($id)
	{
		$this->db->where('status',1);
		$this->db->where('id',$id);
		return $this->db->get($this->table)->result();
	}
	
	public function check_child_category($id)
	{
		$this->db->where('parent_id',$id);
		return $this->db->get($this->table)->result();
	}
	
	function fetchCategoryTree($parent) {
        $this->db->select('*');
        $this->db->where('parent_id',$parent);
    	return $this->db->get('tbl_categories')->result();
    	
    }

   public function get_categories(){

        $this->db->select('*');
        $this->db->from('tbl_categories');
        $this->db->where('parent_id', 0);

        $parent = $this->db->get();
        
        $categories = $parent->result();
        $i=0;
        foreach($categories as $p_cat){

            $categories[$i]->sub = $this->sub_categories($p_cat->id);
            $i++;
        }
        return $categories;
    }

    public function sub_categories($id){

        $this->db->select('*');
        $this->db->from('tbl_categories');
        $this->db->where('parent_id', $id);

        $child = $this->db->get();
        $categories = $child->result();
        $i=0;
        foreach($categories as $p_cat){

            $categories[$i]->sub = $this->sub_categories($p_cat->id);
            $i++;
        }
        return $categories;       
    }


	
}
