<?php
namespace Opencart\Catalog\Model\Tool;
/**
 * Class Image
 *
 * Can be called using $this->load->model('tool/image');
 *
 * @package Opencart\Catalog\Model\Tool
 */
class Image extends \Opencart\System\Engine\Model {
	/**
	 * Resize
	 *
	 * @param string $filename
	 * @param int    $width
	 * @param int    $height
	 * @param string $default
	 *
	 * @throws \Exception
	 *
	 * @return string
	 */
	public function resize(string $filename, int $width, int $height, string $default = ''): string {
		$filename = html_entity_decode($filename, ENT_QUOTES, 'UTF-8');

		$image_path = realpath(DIR_IMAGE . $filename);
		$image_roots = [realpath(DIR_IMAGE), realpath(DIR_IMAGE . 'catalog')];
		$image_allowed = false;

		foreach ($image_roots as $image_root) {
			if ($image_path && $image_root && str_starts_with($image_path, rtrim($image_root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
				$image_allowed = true;
				break;
			}
		}

		if (!$image_path || !is_file(DIR_IMAGE . $filename) || !$image_allowed) {
			return '';
		}

		$extension = pathinfo($filename, PATHINFO_EXTENSION);

		$image_old = $filename;
		$image_new = 'cache/' . oc_substr($filename, 0, oc_strrpos($filename, '.')) . '-' . (int)$width . 'x' . (int)$height . '.' . $extension;

		if (!is_file(DIR_IMAGE . $image_new) || (filemtime(DIR_IMAGE . $image_old) > filemtime(DIR_IMAGE . $image_new))) {
			$info = getimagesize(DIR_IMAGE . $image_old);

			if ($info === false) {
				return '';
			}

			[$width_orig, $height_orig, $image_type] = $info;

			if (!in_array($image_type, [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_GIF, IMAGETYPE_WEBP])) {
				return $this->config->get('config_url') . 'image/' . $image_old;
			}

			$path = '';

			$directories = explode('/', dirname($image_new));

			foreach ($directories as $directory) {
				if (!$path) {
					$path = $directory;
				} else {
					$path = $path . '/' . $directory;
				}

				if (!is_dir(DIR_IMAGE . $path)) {
					@mkdir(DIR_IMAGE . $path, 0777);
				}
			}

			$cache_file = DIR_IMAGE . $image_new;
			$cache_directory = dirname($cache_file);

			// The image cache may be read-only on a deployment. Keep the original
			// image usable and avoid PHP warnings when the cache cannot be written.
			if (!is_dir($cache_directory) || !is_writable($cache_directory)) {
				return $this->config->get('config_url') . 'image/' . str_replace(' ', '%20', $image_old);
			}

			if ($width_orig != $width || $height_orig != $height) {
				$image = new \Opencart\System\Library\Image(DIR_IMAGE . $image_old);
				$image->resize($width, $height, $default);
				@$image->save($cache_file);
			} else {
				@copy(DIR_IMAGE . $image_old, $cache_file);
			}

			if (!is_file($cache_file) || filesize($cache_file) === 0) {
				return $this->config->get('config_url') . 'image/' . str_replace(' ', '%20', $image_old);
			}
		}

		$image_new = str_replace(' ', '%20', $image_new);  // fix bug when attach image on email (gmail.com). it is automatically changing space from " " to +

		return $this->config->get('config_url') . 'image/' . $image_new;
	}
}
