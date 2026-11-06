<?php

/**
 * -------------------------------------------------------------------------
 * Relatorio Comercial plugin for GLPI
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 by the Relatorio Comercial plugin team.
 * @license   MIT https://opensource.org/licenses/mit-license.php
 * -------------------------------------------------------------------------
 */

namespace GlpiPlugin\Relatorioglpicomercial;

use GLPIPDF;

/**
 * A4 document (portrait unless told otherwise) with the Mindworks chrome of
 * the report template (docs/email_tamplates), used by the "Horas por Cliente",
 * "Relatório Comercial SLA" and "Dashboard de Chamados" exports:
 *
 * - on every page, a band with the template's blue-to-navy gradient, the
 *   white logo, the period badge, the eyebrow in cyan and the title;
 * - a footer with the generation date, the pagination and the blue logo.
 *
 * Chrome, cards and donuts are drawn through TCPDF's native API; only the
 * data tables go through writeHTML().
 */
class BrandReportPdfDocument extends GLPIPDF
{
    use PdfCharts;

    private const MARGIN_X      = 12.0;
    private const BAND_HEIGHT   = 33.0;
    private const MARGIN_BOTTOM = 18.0;
    private const FOOTER_LINE_Y = 13.0;

    private const LOGO_BAND_WIDTH   = 44.0;
    private const LOGO_FOOTER_WIDTH = 30.0;

    private string $eyebrow;
    private string $heading;
    private string $period;
    private string $generated_at;

    /**
     * @param string $orientation 'P' (portrait) or 'L' (landscape)
     */
    public function __construct(
        string $eyebrow,
        string $heading,
        string $period,
        string $generated_at,
        string $orientation = 'P'
    ) {
        $this->eyebrow      = $eyebrow;
        $this->heading      = $heading;
        $this->period       = $period;
        $this->generated_at = $generated_at;

        parent::__construct([
            'orientation'   => $orientation,
            'format'        => 'A4',
            'font'          => 'helvetica',
            'font_size'     => 8,
            'margin_left'   => self::MARGIN_X,
            'margin_right'  => self::MARGIN_X,
            'margin_top'    => self::BAND_HEIGHT + 7,
            'margin_bottom' => self::MARGIN_BOTTOM,
            'margin_header' => 0,
            'margin_footer' => 0,
        ]);

        // GLPIPDF::__construct() already adds the first page in GLPI 10.x.
        $this->SetTitle($heading);
        $this->SetSubject($eyebrow);
        $this->SetAuthor('Mindworks Informática Ltda');
    }

    /**
     * Brand band repeated on every page.
     *
     * @return void
     */
    public function Header()
    {
        $width = $this->getPageWidth();
        $right = $width - self::MARGIN_X;

        // .footer-capa of the template: linear-gradient(90deg, #005295, #031c49).
        $this->LinearGradient(0, 0, $width, self::BAND_HEIGHT, Brand::BLUE, Brand::BAND_END);

        $this->drawLogo('#ffffff', self::MARGIN_X, 7, self::LOGO_BAND_WIDTH);

        // Period in an outlined badge, as the year badge of the template.
        $this->SetFont('helvetica', 'B', 8);
        $badge = $this->GetStringWidth($this->period) + 7;
        $this->SetLineStyle(['width' => 0.3, 'color' => Brand::CYAN]);
        $this->RoundedRect($right - $badge, 6.6, $badge, 6.2, 1, '1111', 'D');
        $this->SetTextColor(255, 255, 255);
        $this->SetXY($right - $badge, 6.6);
        $this->Cell($badge, 6.2, $this->period, 0, 0, 'C');

        $this->SetFont('helvetica', 'B', 7.5);
        $this->SetTextColor(...Brand::CYAN);
        $this->setFontSpacing(0.5);
        $this->SetXY(self::MARGIN_X, 16);
        $this->Cell($right - self::MARGIN_X, 4, mb_strtoupper($this->eyebrow), 0, 0, 'L', false, '', 1);
        $this->setFontSpacing(0);

        $this->SetFont('helvetica', 'B', 16);
        $this->SetTextColor(255, 255, 255);
        $this->SetXY(self::MARGIN_X, 20.5);
        $this->Cell($right - self::MARGIN_X, 8, $this->heading, 0, 0, 'L', false, '', 1);

        $this->SetLineStyle(['width' => 0.2, 'color' => [0, 0, 0]]);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('helvetica', '', 8);
    }

    /**
     * @return void
     */
    public function Footer()
    {
        $width  = $this->getPageWidth();
        $line_y = $this->getPageHeight() - self::FOOTER_LINE_Y;
        $logo_x = $width - self::MARGIN_X - self::LOGO_FOOTER_WIDTH;

        $this->SetLineStyle(['width' => 0.26, 'color' => [226, 232, 240]]);
        $this->Line(self::MARGIN_X, $line_y, $width - self::MARGIN_X, $line_y);

        $this->SetFont('helvetica', '', 7.5);
        $this->SetTextColor(148, 163, 184);
        $this->SetXY(self::MARGIN_X, $line_y + 3);
        $this->Cell(
            $logo_x - self::MARGIN_X - 4,
            4.5,
            'Gerado em ' . $this->generated_at . '   |   Página ' . $this->getAliasNumPage() . ' de ' . $this->getAliasNbPages(),
            0,
            0,
            'L'
        );

        $this->drawLogo('#005295', $logo_x, $line_y + 3.3, self::LOGO_FOOTER_WIDTH);

        $this->SetLineStyle(['width' => 0.2, 'color' => [0, 0, 0]]);
    }

    public function writeBody(string $html): void
    {
        $this->writeHTML($html, true, false, true, false, '');
    }

    private function drawLogo(string $color, float $x, float $y, float $width): void
    {
        $svg = Brand::logoSvg($color);
        if ($svg === '') {
            return;
        }

        $this->ImageSVG('@' . $svg, $x, $y, $width, $width / Brand::LOGO_RATIO);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    protected function brandColor(): array
    {
        return Brand::BLUE;
    }
}
