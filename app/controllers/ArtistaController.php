<?php

/**
 * ArtistaController
 *  - páginas:   artista() e perfil()
 *  - AJAX:      seguir(), curtir(), faixasAlbum()
 *  - portfólio: pdf()
 */
class ArtistaController extends Controller {

	/**
	 * Listas que o perfil carrega do DAO.
	 * chave enviada à view => [método do ArtistaDAO, chave "tem conteúdo" enviada à view]
	 */
	private const LISTAS_DO_PERFIL = [
		'letras'         => ['getLetras',                    'temLetras'],
		'videosMusicais' => ['getVideosMusicais',            'temVideos'],
		'videosFilmes'   => ['getFilmes',                    'temFilmes'],
		'series'         => ['getSeries',                    'temSeries'],
		'documentarios'  => ['getDocumentarios',             'temDocumentarios'],
		'novelas'        => ['getNovelas',                   'temNovelas'],
		'publicidades'   => ['getPublicidades',              'temPublicidades'],
		'albuns'         => ['getAlbuns',                    'temAlbuns'],
		'participacoes'  => ['getParticipacoes',             'temParticipacoes'],
		'livros'         => ['getLivros',                    'temLivros'],
		'poemas'         => ['getPoemas',                    'temPoemas'],
		'dizeres'        => ['getDizeres',                   'temDizeres'],
		'premios'        => ['getPremios',                   'temPremios'],
		'noticias'       => ['getNoticiasDoArtista',         'temImprensa'],
		'agenda'         => ['getAgendaDoArtista',           'temAgenda'],
		'fotoAlbum'      => ['getFotoAlbumDoArtista',        'temFotoAlbum'],
		'videojogos'     => ['getVideojogosDoArtista',       'temVideojogos'],
		'artesPlasticas' => ['getArtesPlasticasDoArtista',   'temArtesPlasticas'],
		'ornamentos'     => ['getOrnamentos',                'temOrnamentos'],
	];

	/** Categoria cujo preview aparece dentro da Biografia (a primeira com conteúdo manda). */
	private const ORDEM_PREVIEW = [
		'musicas', 'videos', 'livros', 'quadros',
		'filmes', 'series', 'documentarios', 'novelas', 'publicidades',
		'poemas', 'ornamentos', 'jogos', 'agenda',
	];

	private const TITULOS_PREVIEW = [
		'musicas'       => 'Músicas populares',
		'videos'        => 'Videoclipes',
		'livros'        => 'Livros',
		'quadros'       => 'Quadros',
		'filmes'        => 'Filmes',
		'series'        => 'Séries',
		'documentarios' => 'Documentários',
		'novelas'       => 'Novelas',
		'publicidades'  => 'Publicidades',
		'poemas'        => 'Poemas',
		'ornamentos'    => 'Ornamentos',
		'jogos'         => 'Jogos eletrónicos',
		'agenda'        => 'Eventos',
	];

	private ArtistaDAO $artistaDAO;

	public function __construct() {
		$this->artistaDAO = new ArtistaDAO();
	}

	/* =====================================================================
	 * PÁGINAS
	 * ===================================================================== */

	public function artista(): void
	{
		$this->render('artistas/artista', [
			'seoTitulo'    => 'Artes em Angola — LEA Plataforma Angolana de Artes',
			'seoDescricao' => 'Descobre as categorias artísticas e os artistas registados na LEA, a maior plataforma dedicada às artes em Angola.',
			'seoKeywords'  => 'artes angola, artistas angolanos, música, teatro, literatura, pintura, lea',
			'seoImagem'    => 'https://lea.co.ao/assets/img/og-default.jpg',
			'seoCanonical' => 'https://lea.co.ao/artes',
			'ogType'       => 'website',
			'cssExtra'     => ['/assets/css/paginas/artista.css'],
		]);
	}

	public function perfil(): void
	{		
		$artID = (int) ($_GET['id'] ?? 0);

		if ($artID <= 0 && !empty($_GET['slug'])) {
			$artID = $this->artistaDAO->getIdPorSlug($_GET['slug']) ?? 0;
		}

		$artista = $artID > 0 ? $this->artistaDAO->getById($artID) : null;

		if (!$artista) {
			http_response_code(404);
			(new ErrorController())->notFound();
			return;
		}
		
		// Um só endereço por artista
		$correcto = Helper::artistaUrl($artista);
		$actual   = rtrim(rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');

		if ($actual !== $correcto) {
			$query = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
			header('Location: ' . $correcto . ($query ? '?' . $query : ''), true, 301);
			exit;
		}
		
		$artista['fans'] = $this->artistaDAO->getFans($artID);
		
		// ── Números do artista ──
		$totalPesquisas = $this->artistaDAO->getTotalPesquisas($artID);
		$totalMusicas   = $this->artistaDAO->getTotalMusicas($artID);
		$totalVideos    = $this->artistaDAO->getTotalVideos($artID);

		$statExtra = match ((int) ($artista['ce_categoria_artista'] ?? 0)) {
			1       => ['label' => 'Músicas', 'total' => $totalMusicas],
			2       => ['label' => 'Vídeos',  'total' => $totalVideos],
			7       => ['label' => 'Filmes',  'total' => $totalVideos],
			default => null,
		};

		$ranking = $this->artistaDAO->getRankingVisitas((int) ($artista['visua'] ?? 0));

		// ── Sessão: o utilizador já segue / curtiu ESTE artista? ──
		$utilizadorId = $this->utilizadorLogadoId();
		$jaSegue  = $utilizadorId ? $this->artistaDAO->jaSegue($artID, $utilizadorId)  : false;
		$jaCurtiu = $utilizadorId ? $this->artistaDAO->jaCurtiu($artID, $utilizadorId) : false;

		// ── Conteúdo: só mostrar abas que o artista realmente tem ──
		$temBio     = !empty(trim($artista['bio'] ?? ''));
		$temMusicas = $this->artistaDAO->temConteudo('musicapromocional', 'fk_artid', $artID);
		$musicas    = $temMusicas ? $this->artistaDAO->getMusicas($artID) : [];

		$conteudo = []; // cada lista e o respetivo "tem..." (nomes iguais aos que as views já usam)
		foreach (self::LISTAS_DO_PERFIL as $chave => [$metodo, $temChave]) {
			$conteudo[$chave]    = $this->artistaDAO->$metodo($artID);
			$conteudo[$temChave] = !empty($conteudo[$chave]);
		}

		$abasComConteudo = [
			'musicas'       => $temMusicas,
			'letras'        => $conteudo['temLetras'],
			'videos'        => $conteudo['temVideos'],
			'filmes'        => $conteudo['temFilmes'],
			'series'        => $conteudo['temSeries'],
			'documentarios' => $conteudo['temDocumentarios'],
			'novelas'       => $conteudo['temNovelas'],
			'publicidades'  => $conteudo['temPublicidades'],
			'temAlbuns'     => $conteudo['temAlbuns'],   // (chave com este nome, como as views esperam)
			'participacoes' => $conteudo['temParticipacoes'],
			'livros'        => $conteudo['temLivros'],
			'poemas'        => $conteudo['temPoemas'],
			'dizeres'       => $conteudo['temDizeres'],
			'premios'       => $conteudo['temPremios'],
			'imprensa'      => $conteudo['temImprensa'],
			'agenda'        => $conteudo['temAgenda'],
			'quadros'       => $conteudo['temArtesPlasticas'],
			'ornamentos'    => $conteudo['temOrnamentos'],
			'jogos'         => $conteudo['temVideojogos'],
		];

		// ── Preview dentro da Biografia ──
		$categoriaPreview = null;
		foreach (self::ORDEM_PREVIEW as $categoria) {
			if (!empty($abasComConteudo[$categoria])) {
				$categoriaPreview = $categoria;
				break;
			}
		}
		$previewItems = $this->itensPreview($categoriaPreview, $artID);

		// ── Barra lateral ──
		[$artistaDestaque, $jaSegueArtistaDestaque] = $this->artistaDestaque();

		$artistasRelacionados = $this->artistaDAO->getRelacionados(
			$artID,
			(int) ($artista['ce_categoria_artista'] ?? 0),
			(int) ($artista['ce_provincia'] ?? 0)
		);

		$relacionadosSeguidos = [];
		if ($utilizadorId) {
			foreach ($artistasRelacionados as $rel) {
				if ($this->artistaDAO->jaSegue((int) $rel['artID'], $utilizadorId)) {
					$relacionadosSeguidos[] = (int) $rel['artID'];
				}
			}
		}

		// Versão de teste: mostra o evento mais próximo, passado ou futuro.
		// Em produção trocar por getProximoEvento() (só eventos futuros).
		$proximoEvento = $this->artistaDAO->getProximoEventoTeste(
			$artID,
			(int) ($artista['ce_provincia'] ?? 0)
		);
		
		$tiposEventos = $this->artistaDAO->getTiposEventos();
		
		// ── SEO: título ──
		$nomeSeo = trim(html_entity_decode($artista['nomeA'], ENT_QUOTES, 'UTF-8'));
		$profSeo = trim(preg_split('#[,/;|]#', $artista['prof'] ?? '')[0]); // só a primeira profissão

		$seoTitulo = $profSeo !== ''
			? "$nomeSeo — $profSeo | LEA Angola"
			: "$nomeSeo | LEA Angola";
			
		// ── SEO: descrição ──
		$limpar = function (?string $texto): string {
			$texto = html_entity_decode((string) $texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
			$texto = preg_replace('/<[^>]*>/', ' ', $texto); // etiquetas viram espaço
			return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $texto) ?? '');
		};

		$seoDescricao = $limpar($artista['descricao'] ?? '')
			?: $limpar($artista['bio'] ?? '')
			?: "Conhece $nomeSeo na LEA: perfil, obras e novidades na plataforma angolana de artes.";

		if (mb_strlen($seoDescricao) > 155) {
			$corte  = mb_substr($seoDescricao, 0, 153);
			$espaco = mb_strrpos($corte, ' ');
			if ($espaco !== false) {
				$corte = mb_substr($corte, 0, $espaco);
			}
			$seoDescricao = rtrim($corte, ' ,;:.-') . '…';
		}
		
		// ── SEO: imagem de partilha ──
		$caminho = trim(str_replace(
			['https://www.lea.co.ao', 'http://www.lea.co.ao', 'https://lea.co.ao', 'http://lea.co.ao'],
			'',
			$artista['art_img_url'] ?? ''
		));

		$seoImagem = 'https://lea.co.ao/assets/img/og-default.jpg';

		if ($caminho !== '' && !str_ends_with($caminho, 'temporario.jpg')) {
			// codifica espaços e acentos, sem estragar o que já vem codificado
			$partes = array_map(
				fn($p) => rawurlencode(rawurldecode($p)),
				explode('/', ltrim($caminho, '/'))
			);
			$seoImagem = 'https://lea.co.ao/' . implode('/', $partes);
		}
		
		// ── SEO: dados estruturados (JSON-LD) ──
		$urlPerfil = 'https://lea.co.ao' . Helper::artistaUrl($artista);

		// a coluna traz a etiqueta <script>: fica só o JSON
		$bruto = trim(preg_replace('#</?script[^>]*>#i', '', $artista['json_ld'] ?? ''));
		$dados = json_decode($bruto, true);
		if (!is_array($dados) || (!isset($dados['@type']) && !isset($dados['@graph']))) {
			$dados = null; // vazio ou inválido: gera-se um
		}

		if (isset($dados['@graph']) || ($dados['@type'] ?? '') === 'ProfilePage') {
			$esquema = $dados; // já vem completo
		} else {
			$entidade = $dados ?? ['@type' => 'Person', 'name' => $nomeSeo];
			unset($entidade['@context']);

			$entidade['url'] = $urlPerfil;
			$entidade['description'] ??= $seoDescricao;
			if (!str_ends_with($seoImagem, 'og-default.jpg')) {
				$entidade['image'] ??= $seoImagem;
			}

			$profissoes = array_values(array_filter(array_map('trim', preg_split('#[,/;|&]#', $artista['prof'] ?? ''))));
			if ($profissoes && $entidade['@type'] === 'Person') {
				$entidade['jobTitle'] ??= $profissoes;
			}

			$esquema = [
				'@context'   => 'https://schema.org',
				'@type'      => 'ProfilePage',
				'url'        => $urlPerfil,
				'inLanguage' => 'pt-AO',
				'mainEntity' => $entidade,
			];
		}

		// JSON_HEX_TAG impede que um texto da base feche o <script>
		$jsonLd = json_encode($esquema, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);


		// RENDER FUNCTION
		$this->render('artistas/artista', array_merge($conteudo, [
			'artista'                => $artista,
			'totalPesquisas'         => $totalPesquisas,
			'statExtra'              => $statExtra,
			'ranking'                => $ranking,

			// este artista (nomes antigos, mantidos para as views)
			'jaSegueDestaque'        => $jaSegue,
			'jaCurtiuDestaque'       => $jaCurtiu,

			'temBio'                 => $temBio,
			'temMusicas'             => $temMusicas,
			'musicas'                => $musicas,
			'abasComConteudo'        => $abasComConteudo,
			'categoriaPreview'       => $categoriaPreview,
			'titulosPreview'         => self::TITULOS_PREVIEW,
			'previewItems'           => $previewItems,
			'referencias'            => $this->artistaDAO->getReferencias($artID),
			'tiposEventos'           => $tiposEventos,

			// barra lateral
			'artistaDestaque'        => $artistaDestaque,
			'jaSegueArtistaDestaque' => $jaSegueArtistaDestaque,
			'artistasRelacionados'   => $artistasRelacionados,
			'relacionadosSeguidos'   => $relacionadosSeguidos,
			'proximoEvento'          => $proximoEvento,
			
			// Contracto
			'contratacaoActiva' 	 => $this->artistaDAO->getRepresentanteActivo($artID) !== null,
			
			// utilizador logado
			'utilizadorLogado' 		 => (bool) $utilizadorId,
			
			// SEO e CSS
			'seoTitulo'              => $seoTitulo,
			'seoDescricao'           => $seoDescricao,
			'seoKeywords'            => $artista['palavras_chave'] ?? '',
			'jsonLd'                 => $jsonLd,
			'seoImagem'              => $seoImagem,
			'seoCanonical'           => $urlPerfil,
			'ogType'                 => 'profile',
			'cssExtra'               => [
				'/assets/css/paginas/artista.css',
				'/assets/css/paginas/perfil-pdf-btn.css',
			],
		]));
	}

	/* =====================================================================
	 * AJAX (respondem em JSON)
	 * ===================================================================== */

	public function seguir(): void
	{
		$this->alternarRelacao('jaSegue', 'deixarDeSeguir', 'seguir', 'aSeguir', 'fans');
	}

	public function curtir(): void
	{
		$this->alternarRelacao('jaCurtiu', 'descurtir', 'curtir', 'aCurtir', 'gostei');
	}

	public function faixasAlbum(): void
	{
		$discoId = (int) ($_GET['disco_id'] ?? 0);

		if ($discoId <= 0) {
			$this->json(['erro' => 'disco_id inválido'], 400);
			return;
		}

		$disco = $this->artistaDAO->getDiscoInfo($discoId);

		if (!$disco) {
			$this->json(['erro' => 'álbum não encontrado'], 404);
			return;
		}

		$artista = $this->artistaDAO->getById((int) $disco['fk_artID']);

		$this->json([
			'disco'   => ['nome' => $disco['d_nome'], 'capa' => $disco['d_capa']],
			'artista' => ['nome' => $artista['nomeA'] ?? ''],
			'faixas'  => $this->artistaDAO->getFaixasAlbum($discoId),
		]);
	}
	
	//Contracto
	public function contratar(): void
	{
		$utilizadorId = (int) $this->utilizadorLogadoId();

		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$utilizadorId) {
			$this->json(['ok' => false, 'erro' => 'Inicia sessão para enviar o pedido.'], 401);
			return;
		}

		$artistaId = (int) ($_POST['artista_id'] ?? 0);

		try {
			
			$erro = $this->validarPedido();
			if ($erro !== null) {
				$this->json(['ok' => false, 'erro' => $erro], 422);
				return;
			}
			
			// Sem representante activo, não se grava
			$representanteId = $this->artistaDAO->getRepresentanteActivo($artistaId);
			if ($representanteId === null) {
				$this->json(['ok' => false, 'erro' => 'O serviço de contratação deste artista não está disponível de momento, por não ter sido activado ou por ter expirado.'], 403);
				return;
			}

			// Limite: 1 pedido por artista a cada 30 dias
			$proximaData = $this->artistaDAO->proximoPedidoPermitido($utilizadorId, $artistaId);
			if ($proximaData !== null) {
				$this->json([
					'ok'   => false,
					'erro' => 'Já enviaste um pedido a este artista. Poderás enviar outro a partir de '
							  . date('d/m/Y H:i', strtotime($proximaData)) . '.',
				], 429);
				return;
			}

			// Limite: 3 pedidos nas últimas 24 horas
			if ($this->artistaDAO->contarPedidosUltimas24h($utilizadorId) >= 3) {
				$this->json(['ok' => false, 'erro' => 'Atingiste o limite de 3 pedidos em 24 horas. Tenta novamente mais tarde.'], 429);
				return;
			}

			$nomeCliente = trim($_POST['nome'] ?? '');

			$pedidoId = $this->artistaDAO->guardarPedidoContratacao([
				'ce_artista'          => $artistaId,
				'ce_utilizador'       => $utilizadorId,
				'ce_representante'    => $representanteId,
				'nome_completo'       => $nomeCliente,
				'email'               => trim($_POST['email'] ?? ''),
				'telefone'            => trim($_POST['telefone'] ?? ''),
				'tipo_evento_id'      => (int) ($_POST['tipo_evento_id'] ?? 0),
				'data_evento'         => $_POST['data_evento'] ?? '',
				'local_evento'        => trim($_POST['local_evento'] ?? ''),
				'orcamento'           => $_POST['orcamento'] ?? '',
				'mensagem'            => trim($_POST['mensagem'] ?? ''),
				'consentimento_dados' => isset($_POST['consentimento']) ? 1 : 0,
			]);

			$this->notificarContratacao($pedidoId, $representanteId, $artistaId, $utilizadorId, $nomeCliente);
			
			$this->enviarContratacaoPorEmail($representanteId, $artistaId);
			
			$this->json(['ok' => true]);
		} catch (\Throwable $e) {
			error_log('Contratação: ' . $e->getMessage());
			$this->json(['ok' => false, 'erro' => 'Não foi possível enviar o pedido.'], 500);
			
			error_log('Contratação: ' . $e->getMessage());
			$this->json(['ok' => false, 'erro' => $e->getMessage()], 500); 
		}
	}

	private function validarPedido(): ?string
	{
		// Garante que todos os campos são texto, sem espaços a mais
		foreach (['nome', 'email', 'telefone', 'tipo_evento_id', 'data_evento', 'local_evento', 'orcamento', 'mensagem', 'consentimento'] as $campo) {
			$valor = $_POST[$campo] ?? '';
			$_POST[$campo] = is_string($valor) ? trim(str_replace("\r\n", "\n", $valor)) : '';
		}

		if ($_POST['nome'] === '' || mb_strlen($_POST['nome']) > 100) {
			return 'Indica o teu nome completo.';
		}
		if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($_POST['email']) > 120) {
			return 'Indica um email válido.';
		}
		if (!preg_match('/^\+?[0-9 ()\-]{9,25}$/', $_POST['telefone'])
			|| strlen(preg_replace('/\D/', '', $_POST['telefone'])) < 9) {
			return 'Indica um telefone válido.';
		}
		$tipos = array_map('intval', array_column($this->artistaDAO->getTiposEventos(), 'id'));
		if (!in_array((int) $_POST['tipo_evento_id'], $tipos, true)) {
			return 'Seleciona o tipo de evento.';
		}
		if ($_POST['data_evento'] !== '') {
			$fuso = new DateTimeZone('Africa/Luanda');
			$data = DateTimeImmutable::createFromFormat('!Y-m-d', $_POST['data_evento'], $fuso);
			if (!$data || $data->format('Y-m-d') !== $_POST['data_evento']
				|| $data < new DateTimeImmutable('today', $fuso)) {
				return 'A data do evento é inválida ou já passou.';
			}
		}
		if (mb_strlen($_POST['local_evento']) > 100) {
			return 'O local é demasiado longo.';
		}
		if ($_POST['orcamento'] !== '' && !preg_match('/^\d{1,12}(\.\d{1,2})?$/', $_POST['orcamento'])) {
			return 'Indica um orçamento válido.';
		}
		if (mb_strlen($_POST['mensagem']) > 600) {
			return 'A mensagem não pode ter mais de 600 caracteres.';
		}
		if ($_POST['consentimento'] === '') {
			return 'É necessário aceitar o uso dos teus dados.';
		}
		if (mb_strlen($_POST['mensagem']) > 1000) {
			return 'A mensagem não pode ter mais de 1000 caracteres.';
		}
		$regraEmail = '/^[A-Za-z0-9_%+\-]+(\.[A-Za-z0-9_%+\-]+)*@([A-Za-z0-9]([A-Za-z0-9\-]*[A-Za-z0-9])?\.)+[A-Za-z]{2,}$/D';
		if (!preg_match($regraEmail, $_POST['email']) || mb_strlen($_POST['email']) > 120) {
			return 'Indica um email válido.';
		}
		return null;
	}


	private function notificarContratacao(int $pedidoId, int $representanteId, int $artistaId, int $clienteId, string $nomeCliente): void
	{
		try {
			$artista = $this->artistaDAO->getById($artistaId);

			$this->artistaDAO->criarNotificacao([
				'id_tipo_notificacao' => TipoNotificacao::CONTRATACAO,
				'user_id'             => $representanteId,
				'actor_user_id'       => $clienteId,
				'titulo'              => TipoNotificacao::TITULO_CONTRATACAO,
				'mensagem'            => sprintf(
					TipoNotificacao::MENSAGEM_CONTRATACAO,
					$nomeCliente,
					$artista['nomeA'] ?? 'o artista'
				),
				'entidade_tipo'       => 'pedido_contratacao',
				'entidade_id'         => $pedidoId,
				'url_destino'         => null, // quando existir o painel
			]);
		} catch (\Throwable $e) {
			error_log('Notificação de contratação: ' . $e->getMessage());
		}
	}
	
	private function enviarContratacaoPorEmail(int $representanteId, int $artistaId): void
	{
		try {
			$destino = $this->artistaDAO->getEmailRepresentante($representanteId);
			if ($destino === null) {
				return; // sem email: o representante vê o pedido no painel
			}

			require_once __DIR__ . '/../emails/enviar-contratacao.php';

			$artista = $this->artistaDAO->getById($artistaId);

			enviarEmailContratacao($destino, [
				'artista'      => $artista['nomeA'] ?? '',
				'nome'         => trim($_POST['nome'] ?? ''),
				'email'        => trim($_POST['email'] ?? ''),
				'telefone'     => trim($_POST['telefone'] ?? ''),
				'tipo_evento'  => $this->artistaDAO->getNomeTipoEvento((int) ($_POST['tipo_evento_id'] ?? 0)),
				'data_evento'  => $_POST['data_evento'] ?? '',
				'local_evento' => trim($_POST['local_evento'] ?? ''),
				'orcamento'    => $_POST['orcamento'] ?? '',
				'mensagem'     => trim($_POST['mensagem'] ?? ''),
			]);
		} catch (\Throwable $e) {
			// O pedido já está gravado: só registamos a falha
			error_log('Email de contratação: ' . $e->getMessage());
		}
	}

	/* =====================================================================
	 * PORTFÓLIO EM PDF
	 * ===================================================================== */

	public function pdf(): void
	{
		$artID   = (int) ($_GET['id'] ?? 0);
		$artista = $artID > 0 ? $this->artistaDAO->getById($artID) : null;

		if (!$artista) {
			http_response_code(404);
			echo 'Artista não encontrado.';
			return;
		}

		// TODO (premium): aqui entra a verificação "é o dono E tem plano ativo" (403 se não tiver).
		// Enquanto não existir, NÃO publicar esta rota online.

		// Dompdf (pasta libs/ na raiz do projeto; ajusta se a puseres noutro sítio)
		$autoload = dirname(__DIR__, 2) . '/libs/dompdf/autoload.inc.php';
		if (!is_file($autoload)) {
			http_response_code(500);
			echo 'Biblioteca de PDF não encontrada.';
			return;
		}
		require_once $autoload;

		ini_set('memory_limit', '256M');
		set_time_limit(60);

		// A consulta do artista não traz o nome da categoria; vai buscá-lo (aparece por baixo do nome, na capa)
		if (empty($artista['categoria'])) {
			$artista['categoria'] = $this->artistaDAO->getNomeCategoria((int) ($artista['ce_categoria_artista'] ?? 0)) ?? '';
		}

		// Variáveis usadas pelo template views/artistas/pdf/portfolio.php
		$fotoUri       = $this->imagemParaPdf($artista['art_img_url'] ?? '', 400);
		$dadosPessoais = $this->dadosPessoaisPdf($artista);
		$contactos     = $this->contactosParaPdf($this->artistaDAO->getContactosDoArtista($artID));
		$bioTexto      = $this->biografiaParaPdf((string) ($artista['bio'] ?? ''));
		[$bioTexto, $bioCortada] = $this->resumirBiografia($bioTexto);        // só o início; o resto fica no perfil
		$albuns        = array_map(                                          // os 15 mais recentes, cada um com a capa reduzida
			fn($al) => $al + ['capaUri' => $this->imagemParaPdf($this->caminhoComPasta($al['d_capa'] ?? '', '/artistas/capas/'), 150)],
			$this->artistaDAO->getAlbuns($artID, 15)
		);
		$livros        = array_map(                                          // os 12 mais recentes, cada um com a capa reduzida
			fn($lv) => $lv + ['capaUri' => $this->imagemParaPdf($this->caminhoComPasta($lv['capa_livro'] ?? '', '/images/livros/'), 150)],
			$this->artistaDAO->getLivros($artID, 12)
		);
		$poemas        = $this->artistaDAO->getPoemas($artID, 15);           // os 15 mais recentes
		$dizeres       = $this->artistaDAO->getDizeres($artID, 6);           // as 6 mais recentes
		$artesPlasticas = array_map(                                         // as 9 mais recentes (3 filas de 3), com a imagem reduzida
			fn($ap) => $ap + ['capaUri' => $this->imagemParaPdf($this->caminhoComPasta($ap['caminho'] ?? '', '/'), 260)],
			$this->artistaDAO->getArtesPlasticasDoArtista($artID, 9)
		);
		$ornamentos    = array_map(                                          // os 9 mais recentes, com a imagem reduzida
			fn($o) => $o + ['capaUri' => $this->imagemParaPdf($this->caminhoComPasta($o['imagem_principal'] ?? '', '/'), 260)],
			$this->artistaDAO->getOrnamentos($artID, 9)
		);
		$musicas       = array_map(                                          // as 10 mais recentes, com a capa reduzida
			fn($m) => $m + ['capaUri' => $this->imagemParaPdf($this->caminhoComPasta($m['capa'] ?? '', '/artistas/capas/'), 150)],
			$this->artistaDAO->getMusicasPreview($artID, 10)
		);
		$videoclipes   = array_map(                                          // os 10 mais recentes (categoria 1), com a miniatura reduzida
			fn($v) => $v + ['capaUri' => $this->imagemParaPdf($this->caminhoComPasta($v['imagem_video'] ?? '', '/'), 200)],
			$this->artistaDAO->getVideosPorCategoria($artID, 1, 10)
		);
		$audiovisual   = $this->audiovisualParaPdf($artID);                  // filmes, séries, documentários, novelas, publicidades
		$videojogos    = array_map(                                          // os 8 mais recentes, com a capa reduzida
			fn($j) => $j + ['capaUri' => $this->imagemParaPdf($this->caminhoComPasta($j['capa_url'] ?? '', '/'), 150)],
			$this->artistaDAO->getVideojogosDoArtista($artID, 8)
		);
		$participacoes = array_map(                                          // as 15 mais recentes, com a capa reduzida
			fn($pt) => $pt + ['capaUri' => $this->imagemParaPdf($this->caminhoComPasta($pt['musica_capa'] ?? '', '/artistas/capas/'), 150)],
			$this->artistaDAO->getParticipacoes($artID, 15)
		);
		$galeria       = $this->galeriaParaPdf($artID);                      // até 10 fotos, misturadas de até 5 álbuns
		$premios       = $this->artistaDAO->getPremios($artID, 15);          // os 15 mais recentes
		$atuacoes      = $this->artistaDAO->getAgendaDoArtista($artID, 12); // as 12 mais recentes (as datas futuras vêm primeiro)
		$imprensa      = $this->artistaDAO->getNoticiasDoArtista($artID, 8); // as 8 notícias mais recentes
		$urlPerfil     = 'https://lea.co.ao' . Helper::artistaUrl($artista);
		$dataGeracao   = date('d/m/Y');
		
		
		// Código QR para o perfil do artista 
		$qrUri     = null;
		$geradorQr = dirname(__DIR__, 2) . '/libs/qrcode/LeaQrCode.php';
		if (is_file($geradorQr)) {
			try {
				require_once $geradorQr;
				$qrUri = LeaQrCode::svgDataUri($urlPerfil, 'M', 4);
			} catch (\Throwable $erro) {
				error_log('PDF portfólio: não foi possível gerar o QR: ' . $erro->getMessage());
			}
		} else {
			error_log('PDF portfólio: gerador de QR em falta: ' . $geradorQr);
		}


		try {
			ob_start();
			require dirname(__DIR__, 2) . '/views/artistas/pdf/portfolio.php';
			$html = ob_get_clean();

			$options = new \Dompdf\Options();
			$options->set('isRemoteEnabled', false);        // as imagens vão embutidas
			$options->set('isHtml5ParserEnabled', true);
			$options->set('defaultFont', 'DejaVu Sans');    // letra de reserva (suporta os acentos)

			// Letra do site: DM Sans (texto) e Sora (títulos e números). Os TTF ficam em libs/fonts/
			// e a Dompdf guarda a sua cache em libs/fonts-cache/ (pasta com escrita).
			$raiz        = dirname(__DIR__, 2);
			$pastaFontes = $raiz . '/libs/fonts';
			$pastaCache  = $raiz . '/libs/fonts-cache';
			if (!is_dir($pastaCache)) {
				@mkdir($pastaCache, 0775, true);
			}
			if (is_dir($pastaCache) && is_writable($pastaCache)) {
				$options->set('fontDir', $pastaCache);
				$options->set('fontCache', $pastaCache);
			}
			$options->setChroot([$raiz]);                   // deixa a Dompdf ler os TTF de libs/fonts/

			$dompdf = new \Dompdf\Dompdf($options);
			$this->registarFontes($dompdf, $pastaFontes);
			$dompdf->loadHtml($html, 'UTF-8');
			$dompdf->setPaper('A4', 'portrait');
			$dompdf->render();

			// Numeração: "Pág. 1 de 3", centrada por baixo do rodapé (não precisa de ativar PHP dentro do PDF)
			$canvas      = $dompdf->getCanvas();
			$metricas    = $dompdf->getFontMetrics();
			$fonte       = $metricas->getFont('DejaVu Sans');
			$tamanho     = 7;
			$totalPag    = $canvas->get_page_count();
			$largura     = $metricas->getTextWidth('Pág. ' . $totalPag . ' de ' . $totalPag, $fonte, $tamanho);
			$canvas->page_text(
				($canvas->get_width() - $largura) / 2,
				$canvas->get_height() - 19,
				'Pág. {PAGE_NUM} de {PAGE_COUNT}',
				$fonte,
				$tamanho,
				[0.61, 0.64, 0.69]
			);

			// nada pode ter sido escrito antes do PDF
			while (ob_get_level() > 0) {
				ob_end_clean();
			}
			$dompdf->stream('portfolio-' . $this->slugDoNome($artista['nomeA']) . '.pdf', ['Attachment' => false]);
			exit;
		} catch (\Throwable $erro) {
			while (ob_get_level() > 0) {
				ob_end_clean();
			}
			error_log('PDF portfólio: ' . $erro->getMessage());
			http_response_code(500);
			echo 'Não foi possível gerar o PDF.';
		}
	}

	/** Biografia em texto simples: <br> = quebra de linha, fim de <p>/<div> = parágrafo (como o browser). */
	private function biografiaParaPdf(string $bio): string
	{
		$bio = preg_replace('/\s*[\r\n]+\s*/', ' ', $bio);              // Enter "real" não conta (o browser ignora)
		$bio = preg_replace('/<\s*\/(p|div)\s*>/i', "\n\n", $bio);      // fim de parágrafo
		$bio = preg_replace('/<\s*(br|\/li)\s*\/?>/i', "\n", $bio);     // <br> = quebra
		$bio = html_entity_decode(strip_tags($bio), ENT_QUOTES, 'UTF-8');
		$bio = preg_replace('/[ \t\x{00A0}]+/u', ' ', $bio);            // espaços repetidos (inclui &nbsp;)
		$bio = preg_replace('/ *\n */', "\n", $bio);                    // espaços em volta das quebras

		return trim(preg_replace("/\n{2,}/", "\n\n", $bio));            // 2 ou mais quebras = um parágrafo
	}

	/**
	 * Resumo da biografia para o PDF: parágrafos inteiros até cerca de $max caracteres (pelo menos o primeiro).
	 * Devolve [texto, foi cortada?].
	 */
	private function resumirBiografia(string $texto, int $max = 1200): array
	{
		$paragrafos = preg_split("/\n{2,}/", $texto);
		$escolhidos = [];
		$total      = 0;

		foreach ($paragrafos as $paragrafo) {
			$tamanho = mb_strlen($paragrafo);
			if ($escolhidos && $total + $tamanho > $max) {
				break;
			}
			$escolhidos[] = $paragrafo;
			$total += $tamanho;
		}

		$cortada = count($escolhidos) < count($paragrafos);
		$resumo  = implode("\n\n", $escolhidos);

		// um único parágrafo enorme: corta no fim de uma frase
		if (mb_strlen($resumo) > $max * 1.5) {
			$corte = mb_substr($resumo, 0, $max);
			$pos   = 0;
			foreach (['. ', '! ', '? '] as $fim) {
				$p = mb_strrpos($corte, $fim);
				if ($p !== false) {
					$pos = max($pos, $p);
				}
			}
			$resumo  = $pos > $max * 0.5 ? mb_substr($corte, 0, $pos + 1) : rtrim($corte) . '…';
			$cortada = true;
		}

		return [$resumo, $cortada];
	}

	/**
	 * Imagem guardada na base de dados: aceita o endereço completo (mesmo com "https//" sem os dois pontos)
	 * ou só o nome do ficheiro, que fica na $pasta indicada (ex.: /artistas/capas/, /images/livros/).
	 */
	private function caminhoComPasta(string $valor, string $pasta): string
	{
		$valor = trim(preg_replace('#^(https?)//#i', '$1://', trim($valor)));
		return ($valor !== '' && strpos($valor, '/') === false) ? rtrim($pasta, '/') . '/' . $valor : $valor;
	}

	/**
	 * Devolve a imagem embutida (data URI), ou null se não existir.
	 * Com $larguraMax > 0 reduz a imagem (o PDF fica muito mais leve).
	 */
	private function imagemParaPdf(?string $url, int $larguraMax = 0): ?string
	{
		$rel = trim(str_replace(
			['https://www.lea.co.ao', 'http://www.lea.co.ao', 'https://lea.co.ao', 'http://lea.co.ao'],
			'',
			(string) $url
		));
		$rel = rawurldecode($rel);
		if ($rel === '' || strpos($rel, '..') !== false) {
			return null;
		}

		$dados = $this->lerImagem($rel);
		$info  = $dados !== null ? @getimagesizefromstring($dados) : false;
		if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/gif'], true)) {
			return null;
		}

		if ($larguraMax > 0 && $info[0] > $larguraMax) {
			$reduzida = $this->reduzirImagem($dados, $info, $larguraMax);
			if ($reduzida !== null) {
				return $reduzida;
			}
		}

		return 'data:' . $info['mime'] . ';base64,' . base64_encode($dados);
	}

	/**
	 * Lê a imagem do disco (a partir da raiz do site).
	 * Só em localhost, se o ficheiro não existir, vai buscá-lo ao site online, porque
	 * as imagens podem não estar copiadas para o computador. Em produção nunca faz isto.
	 */
	private function lerImagem(string $rel): ?string
	{
		$caminho = $_SERVER['DOCUMENT_ROOT'] . $rel;
		if (is_file($caminho)) {
			$dados = file_get_contents($caminho);
			return ($dados !== false && $dados !== '') ? $dados : null;
		}

		$host = strtok($_SERVER['HTTP_HOST'] ?? '', ':');
		if (!in_array($host, ['localhost', '127.0.0.1'], true)) {
			return null;
		}

		$endereco = 'https://www.lea.co.ao' . implode('/', array_map('rawurlencode', explode('/', $rel)));
		$contexto = stream_context_create([
			'http' => ['timeout' => 5],
			'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false], // só em localhost, imagens públicas
		]);
		$dados = @file_get_contents($endereco, false, $contexto);

		return ($dados !== false && $dados !== '') ? $dados : null;
	}

	/** Reduz a imagem para $larguraMax px de largura (JPEG), com a extensão GD. Devolve null se não for possível. */
	private function reduzirImagem(string $dados, array $info, int $larguraMax): ?string
	{
		if (!function_exists('imagecreatefromstring')) {
			return null;
		}

		$origem = @imagecreatefromstring($dados);
		if (!$origem) {
			return null;
		}

		$largura    = $info[0];
		$altura     = $info[1];
		$novaAltura = max(1, (int) round($altura * $larguraMax / $largura));

		$destino = imagecreatetruecolor($larguraMax, $novaAltura);
		imagefill($destino, 0, 0, imagecolorallocate($destino, 255, 255, 255)); // fundo branco (PNG transparente)
		imagecopyresampled($destino, $origem, 0, 0, 0, 0, $larguraMax, $novaAltura, $largura, $altura);

		ob_start();
		imagejpeg($destino, null, 82);
		$jpeg = ob_get_clean();

		return $jpeg ? 'data:image/jpeg;base64,' . base64_encode($jpeg) : null;
	}

	/**
	 * Galeria: até $maxFotos fotos, misturadas (uma de cada álbum de cada vez) a partir dos $maxAlbuns
	 * álbuns de fotos mais recentes. Com um só álbum, mostra até $maxFotos desse álbum.
	 * Dentro de cada álbum, as fotos mais vistas vêm primeiro.
	 */
	private function galeriaParaPdf(int $artID, int $maxAlbuns = 5, int $maxFotos = 10): array
	{
		$albuns = $this->artistaDAO->getAlbunsComFotosParaPortfolio($artID, $maxAlbuns);
		if (!$albuns) {
			return [];
		}

		$filas = []; // as fotos de cada álbum, com o título do álbum
		foreach ($albuns as $album) {
			$fotos   = $this->artistaDAO->getFotosDoAlbumParaPortfolio((int) $album['foto_album_id'], $maxFotos);
			$filas[] = array_map(fn($f) => $f + ['album' => $album['titulo']], $fotos);
		}

		// uma foto de cada álbum de cada vez, até chegar a $maxFotos
		$mistura = [];
		for ($i = 0; count($mistura) < $maxFotos; $i++) {
			$adicionou = false;
			foreach ($filas as $fila) {
				if (isset($fila[$i]) && count($mistura) < $maxFotos) {
					$mistura[] = $fila[$i];
					$adicionou = true;
				}
			}
			if (!$adicionou) {
				break;
			}
		}

		// só agora se lêem as imagens (apenas as escolhidas)
		return array_map(
			fn($f) => $f + ['capaUri' => $this->imagemParaPdf($this->caminhoComPasta($f['caminho_fotos'] ?? '', '/fotos/fotos/'), 300)],
			$mistura
		);
	}

	/**
	 * Regista na Dompdf a DM Sans e a Sora (ficheiros TTF em $pasta). Se faltar algum ficheiro ou o registo
	 * falhar, o PDF sai na mesma, com a letra de reserva (DejaVu Sans).
	 * O primeiro PDF demora um pouco mais, porque a Dompdf prepara a fonte e guarda-a em cache.
	 */
	private function registarFontes(\Dompdf\Dompdf $dompdf, string $pasta): void
	{
		// família, peso, estilo, ficheiro
		$fontes = [
			['dm sans', 'normal', 'normal', 'DMSans-Regular.ttf'],
			['dm sans', 'bold',   'normal', 'DMSans-Bold.ttf'],
			['dm sans', 'normal', 'italic', 'DMSans-Italic.ttf'],
			['sora',    'normal', 'normal', 'Sora-Regular.ttf'],
			['sora',    'bold',   'normal', 'Sora-Bold.ttf'],
		];

		$metricas = $dompdf->getFontMetrics();
		foreach ($fontes as [$familia, $peso, $estilo, $ficheiro]) {
			$caminho = $pasta . '/' . $ficheiro;
			if (!is_file($caminho)) {
				error_log('PDF portfólio: fonte em falta: ' . $caminho);
				continue;
			}
			try {
				$metricas->registerFont(['family' => $familia, 'weight' => $peso, 'style' => $estilo], $caminho);
			} catch (\Throwable $erro) {
				error_log('PDF portfólio: não foi possível registar ' . $ficheiro . ': ' . $erro->getMessage());
			}
		}
	}

	/** Filmes, séries, documentários, novelas e publicidades do artista (só os tipos que ele tem), com miniaturas reduzidas. */
	private function audiovisualParaPdf(int $artID): array
	{
		// título da subsecção => [id da categoria de vídeos, método do DAO] (os mesmos do preview do perfil)
		$tipos = [
			'Filmes'        => [2, 'getVideosCategoria'],
			'Séries'        => [3, 'getVideosCategoria'],
			'Documentários' => [4, 'getVideosCategoria'],
			'Novelas'       => [5, 'getVideosCategoria'],
			'Publicidades'  => [6, 'getVideosPorCategoria'],
		];

		$resultado = [];
		foreach ($tipos as $titulo => [$categoriaId, $metodo]) {
			$itens = $this->artistaDAO->$metodo($artID, $categoriaId, 8);
			if (!$itens) {
				continue;
			}
			$resultado[$titulo] = array_map(
				fn($v) => $v + ['capaUri' => $this->imagemParaPdf($this->caminhoComPasta($v['imagem_video'] ?? '', '/'), 200)],
				$itens
			);
		}
		return $resultado;
	}

	/** Linhas "rótulo => valor" dos dados pessoais (mesma lógica do separador do perfil). */
	private function dadosPessoaisPdf(array $a): array
	{
		$valida = fn($v) => !empty($v) && $v !== '0000-00-00' && $v !== '0000' && strtotime($v) !== false;
		$linhas = [];

		if (!empty($a['nomeV'])) {
			$linhas['Nome'] = $a['nomeV'];
		}

		$temNasc  = $valida($a['dataNac'] ?? null);
		$temObito = $valida($a['obito'] ?? null);
		$anoReg   = !empty($a['anoreg']) ? date('Y', strtotime($a['anoreg'])) : null;
		$nascDesconhecida = $temNasc && date('Y', strtotime($a['dataNac'])) === $anoReg;

		if ($temNasc && $temObito) {
			$idade = (new DateTime($a['dataNac']))->diff(new DateTime($a['obito']))->y;
			$linhas['Vida'] = date('Y', strtotime($a['dataNac'])) . ' — ' . date('Y', strtotime($a['obito'])) . " ($idade)";
		} elseif ($temNasc && !$nascDesconhecida) {
			$idade = (new DateTime())->diff(new DateTime($a['dataNac']))->y;
			$linhas['Idade'] = date('d/m/Y', strtotime($a['dataNac'])) . " ($idade)";
		}

		if (!empty($a['provincia'])) {
			$linhas['Naturalidade'] = $a['provincia'];
		}

		$statu = trim($a['statu'] ?? '');
		if ($statu !== '') {
			$civis = ['solteiro', 'solteira', 'casado', 'casada', 'divorciado', 'divorciada',
			          'viuvo', 'viuva', 'desconhecido', 'desconhecida'];
			$linhas[in_array($this->semAcentos($statu), $civis, true) ? 'Estado civil' : 'Designação'] = $statu;
		}

		if ($anoReg !== null && $valida($a['anoreg'] ?? null)) {
			$linhas['Na LEA desde'] = date('d/m/Y', strtotime($a['anoreg']));
		}

		return $linhas;
	}

	/** Contactos e redes sociais prontos a mostrar (só os que estão preenchidos). */
	private function contactosParaPdf(?array $c): array
	{
		if (!$c) {
			return [];
		}

		// as colunas "twitter" e "google" são hoje o X e o TikTok
		$campos = [
			'Email' => 'email', 'Telefone' => 'telefone', 'WhatsApp' => 'whatsapp', 'Website' => 'website',
			'Instagram' => 'instagram', 'Facebook' => 'facebook', 'X' => 'twitter', 'TikTok' => 'google',
		];

		$linhas = [];
		foreach ($campos as $rotulo => $coluna) {
			$valor = trim((string) ($c[$coluna] ?? ''));
			if ($valor !== '') {
				$linhas[$rotulo] = preg_replace('#^https?://(www\.)?#i', '', $valor);
			}
		}
		return $linhas;
	}

	/* =====================================================================
	 * AUXILIARES
	 * ===================================================================== */

	/** Seguir/curtir são iguais: se já existe, desfaz; se não existe, faz. */
	private function alternarRelacao(string $jaTem, string $remover, string $adicionar, string $chaveEstado, string $chaveTotal): void
	{
		$utilizadorId = $this->utilizadorLogadoId();
		if ($utilizadorId === null) {
			$this->json(['logado' => false]);
			return;
		}

		$artistaId = (int) ($_POST['artista_id'] ?? 0);
		if ($artistaId <= 0) {
			$this->json(['erro' => 'artista_id inválido'], 400);
			return;
		}

		if ($this->artistaDAO->$jaTem($artistaId, $utilizadorId)) {
			$total = $this->artistaDAO->$remover($artistaId, $utilizadorId);
			$this->json(['logado' => true, $chaveEstado => false, $chaveTotal => $total]);
		} else {
			$total = $this->artistaDAO->$adicionar($artistaId, $utilizadorId);
			$this->json(['logado' => true, $chaveEstado => true, $chaveTotal => $total]);
		}
	}

	/** Os 3 primeiros itens da categoria escolhida para o preview da Biografia. */
	private function itensPreview(?string $categoria, int $artID): array
	{
		return match ($categoria) {
			'musicas'       => $this->artistaDAO->getMusicasPreview($artID, 3),
			'videos'        => $this->artistaDAO->getVideosPorCategoria($artID, 1, 3),
			'filmes'        => $this->artistaDAO->getVideosCategoria($artID, 2, 3),
			'series'        => $this->artistaDAO->getVideosCategoria($artID, 3, 3),
			'documentarios' => $this->artistaDAO->getVideosCategoria($artID, 4, 3),
			'novelas'       => $this->artistaDAO->getVideosCategoria($artID, 5, 3),
			'publicidades'  => $this->artistaDAO->getVideosPorCategoria($artID, 6, 3),
			'livros'        => $this->artistaDAO->getLivros($artID, 3),
			'poemas'        => $this->artistaDAO->getPoemas($artID, 3),
			'ornamentos'    => $this->artistaDAO->getOrnamentos($artID, 3),
			default         => [],
		};
	}

	private function json(array $dados, int $status = 200): void
	{
		http_response_code($status);
		header('Content-Type: application/json');
		echo json_encode($dados);
	}

	private function semAcentos(string $texto): string
	{
		return strtr(mb_strtolower(trim($texto)), [
			'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e',
			'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c',
		]);
	}

	private function slugDoNome(string $nome): string
	{
		return trim(preg_replace('/[^a-z0-9]+/', '-', $this->semAcentos($nome)), '-') ?: 'artista';
	}
	
	
	//reportes de erros 
	private const TIPOS_REPORTE = ['biografia', 'dados_pessoais', 'obra', 'foto', 'referencias', 'outro'];

	public function reportar(): void
	{
		$utilizadorId = (int) $this->utilizadorLogadoId();

		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$utilizadorId) {
			$this->json(['ok' => false, 'erro' => 'Inicia sessão para reportar.'], 401);
			return;
		}

		$campo = fn(string $nome): string =>
			is_string($_POST[$nome] ?? null) ? trim(str_replace("\r\n", "\n", $_POST[$nome])) : '';

		$artistaId = (int) $campo('artista_id');
		$tipo      = $campo('tipo_erro');
		$descricao = $campo('descricao');
		$fonte     = $campo('fonte');

		$erro = null;
		if (!in_array($tipo, self::TIPOS_REPORTE, true)) {
			$erro = 'Seleciona o que está errado.';
		} elseif (mb_strlen($descricao) < 10 || mb_strlen($descricao) > 1000) {
			$erro = 'A descrição deve ter entre 10 e 1000 caracteres.';
		} elseif (mb_strlen($fonte) > 500) {
			$erro = 'A fonte é demasiado longa.';
		}

		if ($erro === null) {
			if ($fonte !== '' && !preg_match('#^https?://#i', $fonte)) {
				$fonte = 'https://' . $fonte;
			}
			$partes = parse_url($fonte) ?: [];
			$regra  = '/^([a-z0-9]([a-z0-9\-]*[a-z0-9])?\.)+[a-z]{2,}$/iD';

			if (preg_match('/\s/', $fonte) || isset($partes['user']) || isset($partes['pass'])
				|| !preg_match($regra, $partes['host'] ?? '') || mb_strlen($fonte) > 500) {
				$erro = 'Indica um link válido para a fonte.';
			}
		}

		if ($erro !== null) {
			$this->json(['ok' => false, 'erro' => $erro], 422);
			return;
		}

		try {
			if ($artistaId <= 0 || !$this->artistaDAO->getById($artistaId)) {
				$this->json(['ok' => false, 'erro' => 'Artista não encontrado.'], 404);
				return;
			}

			if ($this->artistaDAO->contarReportesUltimas24h($utilizadorId) >= 3) {
				$this->json(['ok' => false, 'erro' => 'Atingiste o limite de 3 reportes em 24 horas.'], 429);
				return;
			}

			$this->artistaDAO->guardarReportePerfil([
				'ce_artista'    => $artistaId,
				'ce_utilizador' => $utilizadorId,
				'tipo_erro'     => $tipo,
				'descricao'     => $descricao,
				'fonte'         => $fonte,
			]);

			$this->json(['ok' => true]);
		} catch (\Throwable $e) {
			error_log('Reporte de perfil: ' . $e->getMessage());
			$this->json(['ok' => false, 'erro' => 'Não foi possível enviar o reporte.'], 500);
		}
	}
}