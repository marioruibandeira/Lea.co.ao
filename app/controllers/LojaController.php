<?php

class LojaController extends Controller 
{
	private LojaDAO $lojaDAO;
	
    public function index(): void {
        $this->render('loja/loja', []);
    }
	
	public function loja(): void
	{
		$this->render('loja/loja', [
			'seoTitulo'    => 'Loja LEA Angola — Serviços para Artistas e Profissionais da Cultura',
			'seoDescricao' => 'Descobre os serviços da Loja LEA. Certificação de artistas, perfis premium, divulgação, promoção cultural e outras soluções para fortalecer a tua presença no mercado artístico angolano.',
			'seoKeywords'  => 'loja lea angola, serviços para artistas, perfil premium artista, certificação artista, promoção cultural, divulgação artística angola',
			'seoImagem'    => 'https://lea.co.ao/assets/img/og-default.jpg',
			'seoCanonical' => 'https://lea.co.ao/loja/',
			'ogType'       => 'website',
			'cssExtra'     => [
				'/assets/css/paginas/loja.css'
			],
		]);
	}
	
    public function certificacao(): void {
        $this->render('loja/certificacao', [
			'seoTitulo'    => 'Certificação de Artistas — LEA Angola',
			'seoDescricao' => 'Certifica-te como artista real na LEA e destaca-te com o selo de verificação azul. Adere ao pacote básico e cria a tua conta oficial.',
			'seoKeywords'  => 'certificação artista angola, artista verificado angola, lea certificação, selo verificação artista angolano',
			'seoImagem'    => 'https://lea.co.ao/assets/img/og-default.jpg',
			'seoCanonical' => 'https://lea.co.ao/loja/certificacao',
			'ogType'       => 'website',
			'cssExtra'     => [
				'/assets/css/paginas/certificacao.css'
			],
		]);
    }
}