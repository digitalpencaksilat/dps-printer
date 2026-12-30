<?php 
defined('BASEPATH') OR exit('No direct script access allowed');

class Config_form_library
{
	/**
	 * Library ini digunakan untuk mengenerate form dari file config,
	 * sehingga file config dapat di kustomisasi tanpa membuka file melalui text editor/sejenisnya.
	 * 
	 * note : banyak digunakan oleh super admin
	 */
    public function __construct()
    {
        $this->CI = &get_instance();
    }

	public function form_tag_open()
	{
		return '<form action="'.base_url('utilities/config/set').'" method="post" novalidate class="needs-validation" enctype="multipart/form-data">';
	}
	
	public function form_tag_close($button = true)
	{
		return '
				<button class="btn btn-primary m-0 w-100" type="submit">
					Edit Configuration
				</button>
			</form>
		';
	}
	
	public function generate_input($nama_konfigurasi, $value, $with_label = true)
	{
		$html = '';
		if(is_bool($value)){

			$html .= '<p class="form-label">';
			$html .= ($with_label == TRUE) ? humanize($nama_konfigurasi)." ?": " ";
			$html .= '</p>';

			$html .= '<div class="form-check">';
			$html .= '<input class="form-check-input" ';
			$html .= ' type="radio" id="radio'.camelize($nama_konfigurasi).'True" value="true"';
			$html .=  ' name="'.$nama_konfigurasi.'"';
			$html .=  ($value == TRUE) ? ' checked' : " ";
			$html .=  '>';
			$html .=  '<label class="form-check-label" for="radio'.camelize($nama_konfigurasi).'True">True</label>';
			$html .= '</div>';


			$html .= '<div class="form-check">';
			$html .= '<input class="form-check-input" ';
			$html .= ' type="radio" id="radio'.camelize($nama_konfigurasi).'False" value="false"';
			$html .=  ' name="'.$nama_konfigurasi.'"';
			$html .=  ($value == FALSE) ? ' checked' : " ";
			$html .=  '>';
			$html .=  '<label class="form-check-label" for="radio'.camelize($nama_konfigurasi).'False">False</label>';
			$html .= '</div>';

		}elseif(is_string($value)){
			$html = '<div class="mb-3">';
			$html .= '<label for="formInput'.camelize($nama_konfigurasi).'" class="form-label">'.humanize($nama_konfigurasi).'</label>';
			$html .= '<input type="text" class="form-control" ';
			$html .= '  id="formInput'.camelize($nama_konfigurasi).'" value="'.$value.'"';
			$html .=  ' name="'.$nama_konfigurasi.'"';
			$html .=  '>';
			$html .=  '</div>';
			
		}elseif(is_array($value)){
			if(isset($value["type"]) && $value["type"] == "file"){
				$html .= '<label for="formInput'.camelize($nama_konfigurasi).'" class="form-label">'.humanize($nama_konfigurasi).'</label>';
				foreach ($value as $key => $value) {
					$html .= '<input type="hidden" name="'.$nama_konfigurasi.'['.$key.']" value="'.$value.'">';
				}
				$html .= '<input type="file" class="form-control" ';
				$html .= '  id="formInput'.camelize($nama_konfigurasi).'" value=""';
				$html .=  ' name="'.$nama_konfigurasi.'"';
				$html .=  '>';
			}
		}elseif(is_int($value)){

			$html = '<div class="mb-3">';
			$html .= '<label for="formInput'.camelize($nama_konfigurasi).'" class="form-label">'.humanize($nama_konfigurasi).'</label>';
			$html .= '<input type="number" class="form-control" ';
			$html .= '  id="formInput'.camelize($nama_konfigurasi).'" value="'.$value.'"';
			$html .=  ' name="'.$nama_konfigurasi.'"';
			$html .=  '>';
			$html .=  '</div>';
			
		}
		return $html;
	}
}


/* End of file Config_form_library.php and path /application/libraries/Config_form_library.php */
