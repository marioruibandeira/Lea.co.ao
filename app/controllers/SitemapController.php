<?php
class SitemapController
{
	public function index(): void
	{
		$base = 'https://lea.co.ao';
		$urls = [$base . '/', $base . '/artes', $base . '/artistas', $base . '/noticias'];

		foreach ((new ArtistaDAO())->getArtistasSitemap() as $artista) {
			$urls[] = $base . Helper::artistaUrl($artista);
		}

		header('Content-Type: application/xml; charset=UTF-8');
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ($urls as $url) {
			echo '  <url><loc>' . htmlspecialchars($url, ENT_XML1, 'UTF-8') . "</loc></url>\n";
		}
		echo '</urlset>';
	}
}