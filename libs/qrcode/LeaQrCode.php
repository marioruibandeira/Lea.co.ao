<?php
/**
 * LeaQrCode — gerador de códigos QR em PHP puro, sem dependências nem extensões.
 * Só codifica em modo "byte" (serve para endereços e texto em geral), versões 1 a 40.
 *
 * Uso:
 *   require_once 'LeaQrCode.php';
 *   $matriz = LeaQrCode::matriz('https://lea.co.ao/artista/x-1');   // bool[][], true = módulo escuro
 *   $svg    = LeaQrCode::svg('https://lea.co.ao/artista/x-1');      // imagem SVG pronta a usar
 *
 * Baseado na "QR Code generator library" de Project Nayuki (https://www.nayuki.io/page/qr-code-generator-library).
 *
 * Copyright (c) Project Nayuki. (MIT License)
 * Permission is hereby granted, free of charge, to any person obtaining a copy of this software and
 * associated documentation files (the "Software"), to deal in the Software without restriction, including
 * without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the
 * following conditions:
 * - The above copyright notice and this permission notice shall be included in all copies or substantial
 *   portions of the Software.
 * - The Software is provided "as is", without warranty of any kind, express or implied, including but not
 *   limited to the warranties of merchantability, fitness for a particular purpose and noninfringement. In
 *   no event shall the authors or copyright holders be liable for any claim, damages or other liability,
 *   whether in an action of contract, tort or otherwise, arising from, out of or in connection with the
 *   Software or the use or other dealings in the Software.
 */
class LeaQrCode
{
    /** nível de correção => [ordinal] ; os bits do formato vêm em BITS_FORMATO */
    private const NIVEIS = ['L' => 0, 'M' => 1, 'Q' => 2, 'H' => 3];
    private const BITS_FORMATO = [1, 0, 3, 2];

    private const ECC_CODEWORDS_PER_BLOCK = [
        [-1, 7, 10, 15, 20, 26, 18, 20, 24, 30, 18, 20, 24, 26, 30, 22, 24, 28, 30, 28, 28, 28, 28, 30, 30, 26, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
        [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28],
        [-1, 13, 22, 18, 26, 18, 24, 18, 22, 20, 24, 28, 26, 24, 20, 30, 24, 28, 28, 26, 30, 28, 30, 30, 30, 30, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
        [-1, 17, 28, 22, 16, 22, 28, 26, 26, 24, 28, 24, 28, 22, 24, 24, 30, 28, 28, 26, 28, 30, 24, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
    ];

    private const NUM_ERROR_CORRECTION_BLOCKS = [
        [-1, 1, 1, 1, 1, 1, 2, 2, 2, 2, 4, 4, 4, 4, 4, 6, 6, 6, 6, 7, 8, 8, 9, 9, 10, 12, 12, 12, 13, 14, 15, 16, 17, 18, 19, 19, 20, 21, 22, 24, 25],
        [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49],
        [-1, 1, 1, 2, 2, 4, 4, 6, 6, 8, 8, 8, 10, 12, 16, 12, 17, 16, 18, 21, 20, 23, 23, 25, 27, 29, 34, 34, 35, 38, 40, 43, 45, 48, 51, 53, 56, 59, 62, 65, 68],
        [-1, 1, 1, 2, 4, 4, 4, 5, 6, 8, 8, 11, 11, 16, 16, 18, 16, 19, 21, 25, 25, 25, 34, 30, 32, 35, 37, 40, 42, 45, 48, 51, 54, 57, 60, 63, 66, 70, 74, 77, 81],
    ];

    private int $versao;
    private int $nivel;
    private int $tamanho;
    /** @var bool[][] */
    private array $modulos = [];
    /** @var bool[][] */
    private array $funcao = [];

    /** Matriz do código (linha, coluna); true = módulo escuro. */
    public static function matriz(string $texto, string $nivel = 'M'): array
    {
        return self::codificar($texto, $nivel)->modulos;
    }

    /** Imagem SVG do código ($borda = margem branca, em módulos; 4 é o mínimo recomendado). */
    public static function svg(string $texto, string $nivel = 'M', int $borda = 4, string $cor = '#000000'): string
    {
        $m     = self::matriz($texto, $nivel);
        $total = count($m) + $borda * 2;
        $d     = '';
        foreach ($m as $y => $linha) {
            foreach ($linha as $x => $escuro) {
                if ($escuro) {
                    $d .= 'M' . ($x + $borda) . ',' . ($y + $borda) . 'h1v1h-1z';
                }
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" version="1.1" viewBox="0 0 ' . $total . ' ' . $total
            . '" width="' . $total . '" height="' . $total . '">'
            . '<rect x="0" y="0" width="' . $total . '" height="' . $total . '" fill="#FFFFFF"/>'
            . '<path d="' . $d . '" fill="' . $cor . '"/></svg>';
    }

    /** O mesmo SVG, como endereço de dados (data URI) para usar em <img src="...">. */
    public static function svgDataUri(string $texto, string $nivel = 'M', int $borda = 4, string $cor = '#000000'): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode(self::svg($texto, $nivel, $borda, $cor));
    }

    // ──────────────────────────────────────────────────────────────────────────

    private static function codificar(string $texto, string $nivel): self
    {
        $ordinal = self::NIVEIS[strtoupper($nivel)] ?? self::NIVEIS['M'];
        $dados   = $texto === '' ? [] : array_values(unpack('C*', $texto));
        $n       = count($dados);

        // menor versão em que o texto cabe
        $versao = 0;
        $usados = 0;
        for ($v = 1; $v <= 40; $v++) {
            $ccBits = $v <= 9 ? 8 : 16;
            if ($n >= (1 << $ccBits)) {
                continue;
            }
            $usados = 4 + $ccBits + 8 * $n;
            if ($usados <= self::numDataCodewords($v, $ordinal) * 8) {
                $versao = $v;
                break;
            }
        }
        if ($versao === 0) {
            throw new InvalidArgumentException('Texto demasiado longo para um código QR.');
        }

        // sobe o nível de correção de erros enquanto os dados continuarem a caber
        foreach ([1, 2, 3] as $novo) {
            if ($usados <= self::numDataCodewords($versao, $novo) * 8) {
                $ordinal = $novo;
            }
        }

        // bits: modo (byte), nº de caracteres, dados, terminador, enchimento
        $bits = [];
        $juntar = function (int $valor, int $quantidade) use (&$bits): void {
            for ($i = $quantidade - 1; $i >= 0; $i--) {
                $bits[] = ($valor >> $i) & 1;
            }
        };
        $juntar(4, 4);
        $juntar($n, $versao <= 9 ? 8 : 16);
        foreach ($dados as $byte) {
            $juntar($byte, 8);
        }
        $capacidade = self::numDataCodewords($versao, $ordinal) * 8;
        $juntar(0, min(4, $capacidade - count($bits)));
        $juntar(0, (8 - count($bits) % 8) % 8);
        for ($pad = 0xEC; count($bits) < $capacidade; $pad = ($pad === 0xEC ? 0x11 : 0xEC)) {
            $juntar($pad, 8);
        }

        $codewords = array_fill(0, intdiv(count($bits), 8), 0);
        foreach ($bits as $i => $bit) {
            $codewords[$i >> 3] |= $bit << (7 - ($i & 7));
        }

        return new self($versao, $ordinal, $codewords);
    }

    private function __construct(int $versao, int $nivel, array $dados)
    {
        $this->versao  = $versao;
        $this->nivel   = $nivel;
        $this->tamanho = $versao * 4 + 17;

        $linha = array_fill(0, $this->tamanho, false);
        $this->modulos = array_fill(0, $this->tamanho, $linha);
        $this->funcao  = array_fill(0, $this->tamanho, $linha);

        $this->desenharPadroesFuncao();
        $this->desenharCodewords($this->juntarEccEIntercalar($dados));

        // escolhe a máscara com menor penalização
        $melhor    = 0;
        $minPenal  = PHP_INT_MAX;
        for ($i = 0; $i < 8; $i++) {
            $this->aplicarMascara($i);
            $this->desenharBitsFormato($i);
            $penal = $this->penalizacao();
            if ($penal < $minPenal) {
                $melhor   = $i;
                $minPenal = $penal;
            }
            $this->aplicarMascara($i); // desfaz (XOR)
        }
        $this->aplicarMascara($melhor);
        $this->desenharBitsFormato($melhor);
        $this->funcao = [];
    }

    // ── desenho ──────────────────────────────────────────────────────────────

    private function definirFuncao(int $x, int $y, bool $escuro): void
    {
        $this->modulos[$y][$x] = $escuro;
        $this->funcao[$y][$x]  = true;
    }

    private function desenharPadroesFuncao(): void
    {
        for ($i = 0; $i < $this->tamanho; $i++) {
            $this->definirFuncao(6, $i, $i % 2 === 0);
            $this->definirFuncao($i, 6, $i % 2 === 0);
        }

        $this->desenharLocalizador(3, 3);
        $this->desenharLocalizador($this->tamanho - 4, 3);
        $this->desenharLocalizador(3, $this->tamanho - 4);

        $pos = $this->posicoesAlinhamento();
        $num = count($pos);
        for ($i = 0; $i < $num; $i++) {
            for ($j = 0; $j < $num; $j++) {
                $canto = ($i === 0 && $j === 0) || ($i === 0 && $j === $num - 1) || ($i === $num - 1 && $j === 0);
                if (!$canto) {
                    $this->desenharAlinhamento($pos[$i], $pos[$j]);
                }
            }
        }

        $this->desenharBitsFormato(0); // valor provisório
        $this->desenharVersao();
    }

    private function desenharBitsFormato(int $mascara): void
    {
        $dados = self::BITS_FORMATO[$this->nivel] << 3 | $mascara;
        $resto = $dados;
        for ($i = 0; $i < 10; $i++) {
            $resto = ($resto << 1) ^ (($resto >> 9) * 0x537);
        }
        $bits = ($dados << 10 | $resto) ^ 0x5412;

        for ($i = 0; $i <= 5; $i++) {
            $this->definirFuncao(8, $i, self::bit($bits, $i));
        }
        $this->definirFuncao(8, 7, self::bit($bits, 6));
        $this->definirFuncao(8, 8, self::bit($bits, 7));
        $this->definirFuncao(7, 8, self::bit($bits, 8));
        for ($i = 9; $i < 15; $i++) {
            $this->definirFuncao(14 - $i, 8, self::bit($bits, $i));
        }

        for ($i = 0; $i < 8; $i++) {
            $this->definirFuncao($this->tamanho - 1 - $i, 8, self::bit($bits, $i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->definirFuncao(8, $this->tamanho - 15 + $i, self::bit($bits, $i));
        }
        $this->definirFuncao(8, $this->tamanho - 8, true);
    }

    private function desenharVersao(): void
    {
        if ($this->versao < 7) {
            return;
        }
        $resto = $this->versao;
        for ($i = 0; $i < 12; $i++) {
            $resto = ($resto << 1) ^ (($resto >> 11) * 0x1F25);
        }
        $bits = $this->versao << 12 | $resto;

        for ($i = 0; $i < 18; $i++) {
            $bit = self::bit($bits, $i);
            $a   = $this->tamanho - 11 + $i % 3;
            $b   = intdiv($i, 3);
            $this->definirFuncao($a, $b, $bit);
            $this->definirFuncao($b, $a, $bit);
        }
    }

    private function desenharLocalizador(int $x, int $y): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $dist = max(abs($dx), abs($dy));
                $xx = $x + $dx;
                $yy = $y + $dy;
                if ($xx >= 0 && $xx < $this->tamanho && $yy >= 0 && $yy < $this->tamanho) {
                    $this->definirFuncao($xx, $yy, $dist !== 2 && $dist !== 4);
                }
            }
        }
    }

    private function desenharAlinhamento(int $x, int $y): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $this->definirFuncao($x + $dx, $y + $dy, max(abs($dx), abs($dy)) !== 1);
            }
        }
    }

    private function desenharCodewords(array $dados): void
    {
        $total = count($dados) * 8;
        $i     = 0;
        for ($direita = $this->tamanho - 1; $direita >= 1; $direita -= 2) {
            $col = $direita <= 6 ? $direita - 1 : $direita;
            for ($vert = 0; $vert < $this->tamanho; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x    = $col - $j;
                    $sobe = (($col + 1) & 2) === 0;
                    $y    = $sobe ? $this->tamanho - 1 - $vert : $vert;
                    if (!$this->funcao[$y][$x] && $i < $total) {
                        $this->modulos[$y][$x] = self::bit($dados[$i >> 3], 7 - ($i & 7));
                        $i++;
                    }
                }
            }
        }
    }

    private function aplicarMascara(int $mascara): void
    {
        for ($y = 0; $y < $this->tamanho; $y++) {
            for ($x = 0; $x < $this->tamanho; $x++) {
                if (!$this->funcao[$y][$x] && self::mascaraZero($mascara, $x, $y)) {
                    $this->modulos[$y][$x] = !$this->modulos[$y][$x];
                }
            }
        }
    }

    private static function mascaraZero(int $m, int $x, int $y): bool
    {
        switch ($m) {
            case 0:  return ($x + $y) % 2 === 0;
            case 1:  return $y % 2 === 0;
            case 2:  return $x % 3 === 0;
            case 3:  return ($x + $y) % 3 === 0;
            case 4:  return (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0;
            case 5:  return $x * $y % 2 + $x * $y % 3 === 0;
            case 6:  return ($x * $y % 2 + $x * $y % 3) % 2 === 0;
            default: return (($x + $y) % 2 + $x * $y % 3) % 2 === 0;
        }
    }

    // ── correção de erros (Reed-Solomon) ─────────────────────────────────────

    private function juntarEccEIntercalar(array $dados): array
    {
        $numBlocos   = self::NUM_ERROR_CORRECTION_BLOCKS[$this->nivel][$this->versao];
        $eccBloco    = self::ECC_CODEWORDS_PER_BLOCK[$this->nivel][$this->versao];
        $brutos      = intdiv(self::numModulosDados($this->versao), 8);
        $blocosCurtos = $numBlocos - $brutos % $numBlocos;
        $tamCurto    = intdiv($brutos, $numBlocos);

        $blocos  = [];
        $divisor = self::rsDivisor($eccBloco);
        $k       = 0;
        for ($i = 0; $i < $numBlocos; $i++) {
            $dat = array_slice($dados, $k, $tamCurto - $eccBloco + ($i < $blocosCurtos ? 0 : 1));
            $k  += count($dat);
            $ecc = self::rsResto($dat, $divisor);
            if ($i < $blocosCurtos) {
                $dat[] = 0;
            }
            $blocos[] = array_merge($dat, $ecc);
        }

        $resultado = [];
        $compr     = count($blocos[0]);
        for ($i = 0; $i < $compr; $i++) {
            foreach ($blocos as $j => $bloco) {
                if ($i !== $tamCurto - $eccBloco || $j >= $blocosCurtos) {
                    $resultado[] = $bloco[$i];
                }
            }
        }
        return $resultado;
    }

    private static function rsDivisor(int $grau): array
    {
        $r = array_fill(0, $grau, 0);
        $r[$grau - 1] = 1;
        $raiz = 1;
        for ($i = 0; $i < $grau; $i++) {
            for ($j = 0; $j < $grau; $j++) {
                $r[$j] = self::rsMultiplicar($r[$j], $raiz);
                if ($j + 1 < $grau) {
                    $r[$j] ^= $r[$j + 1];
                }
            }
            $raiz = self::rsMultiplicar($raiz, 0x02);
        }
        return $r;
    }

    private static function rsResto(array $dados, array $divisor): array
    {
        $r = array_fill(0, count($divisor), 0);
        foreach ($dados as $b) {
            $fator = $b ^ array_shift($r);
            $r[]   = 0;
            foreach ($divisor as $i => $coef) {
                $r[$i] ^= self::rsMultiplicar($coef, $fator);
            }
        }
        return $r;
    }

    private static function rsMultiplicar(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z;
    }

    // ── penalizações (escolha da máscara) ────────────────────────────────────

    private function penalizacao(): int
    {
        $res = 0;
        $n   = $this->tamanho;
        $m   = $this->modulos;

        for ($y = 0; $y < $n; $y++) {
            $cor = false;
            $run = 0;
            $hist = [0, 0, 0, 0, 0, 0, 0];
            for ($x = 0; $x < $n; $x++) {
                if ($m[$y][$x] === $cor) {
                    $run++;
                    if ($run === 5) {
                        $res += 3;
                    } elseif ($run > 5) {
                        $res++;
                    }
                } else {
                    $this->historicoAdicionar($run, $hist);
                    if (!$cor) {
                        $res += $this->contarPadroes($hist) * 40;
                    }
                    $cor = $m[$y][$x];
                    $run = 1;
                }
            }
            $res += $this->terminarEContar($cor, $run, $hist) * 40;
        }

        for ($x = 0; $x < $n; $x++) {
            $cor = false;
            $run = 0;
            $hist = [0, 0, 0, 0, 0, 0, 0];
            for ($y = 0; $y < $n; $y++) {
                if ($m[$y][$x] === $cor) {
                    $run++;
                    if ($run === 5) {
                        $res += 3;
                    } elseif ($run > 5) {
                        $res++;
                    }
                } else {
                    $this->historicoAdicionar($run, $hist);
                    if (!$cor) {
                        $res += $this->contarPadroes($hist) * 40;
                    }
                    $cor = $m[$y][$x];
                    $run = 1;
                }
            }
            $res += $this->terminarEContar($cor, $run, $hist) * 40;
        }

        for ($y = 0; $y < $n - 1; $y++) {
            for ($x = 0; $x < $n - 1; $x++) {
                $c = $m[$y][$x];
                if ($c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) {
                    $res += 3;
                }
            }
        }

        $escuros = 0;
        foreach ($m as $linha) {
            foreach ($linha as $celula) {
                if ($celula) {
                    $escuros++;
                }
            }
        }
        $total = $n * $n;
        $k     = intdiv(abs($escuros * 20 - $total * 10) + $total - 1, $total) - 1;
        $res  += $k * 10;

        return $res;
    }

    private function contarPadroes(array $h): int
    {
        $n    = $h[1];
        $core = $n > 0 && $h[2] === $n && $h[4] === $n && $h[5] === $n && $h[3] === $n * 3;
        return (($core && $h[0] >= $n * 4 && $h[6] >= $n) ? 1 : 0)
             + (($core && $h[6] >= $n * 4 && $h[0] >= $n) ? 1 : 0);
    }

    private function terminarEContar(bool $corAtual, int $comprAtual, array &$h): int
    {
        if ($corAtual) {
            $this->historicoAdicionar($comprAtual, $h);
            $comprAtual = 0;
        }
        $comprAtual += $this->tamanho;
        $this->historicoAdicionar($comprAtual, $h);
        return $this->contarPadroes($h);
    }

    private function historicoAdicionar(int $compr, array &$h): void
    {
        if ($h[0] === 0) {
            $compr += $this->tamanho;
        }
        array_unshift($h, $compr);
        array_pop($h);
    }

    // ── tabelas e contas da versão ───────────────────────────────────────────

    private function posicoesAlinhamento(): array
    {
        if ($this->versao === 1) {
            return [];
        }
        $num   = intdiv($this->versao, 7) + 2;
        $passo = $this->versao === 32 ? 26 : intdiv($this->versao * 4 + $num * 2 + 1, $num * 2 - 2) * 2;
        $res   = [];
        for ($i = 0; $i < $num - 1; $i++) {
            $res[] = $this->tamanho - 7 - $i * $passo;
        }
        $res[] = 6;
        return array_reverse($res);
    }

    private static function numModulosDados(int $v): int
    {
        $res = (16 * $v + 128) * $v + 64;
        if ($v >= 2) {
            $num  = intdiv($v, 7) + 2;
            $res -= (25 * $num - 10) * $num - 55;
            if ($v >= 7) {
                $res -= 36;
            }
        }
        return $res;
    }

    private static function numDataCodewords(int $v, int $nivel): int
    {
        return intdiv(self::numModulosDados($v), 8)
             - self::ECC_CODEWORDS_PER_BLOCK[$nivel][$v] * self::NUM_ERROR_CORRECTION_BLOCKS[$nivel][$v];
    }

    private static function bit(int $x, int $i): bool
    {
        return (($x >> $i) & 1) !== 0;
    }
}
