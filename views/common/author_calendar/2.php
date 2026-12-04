<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Author Calendar</title>
	<style>
	@font-face {
		font-family: 'Poppins-Regular';
		font-weight: 400;
		src: url('<?= base_url('assets/global/fonts/Poppins-Regular.ttf') ?>') format("truetype");
	}
	@font-face {
		font-family: 'Poppins-Bold';
		font-weight: 800;
		src: url('<?= base_url('assets/global/fonts/Poppins-Bold.ttf') ?>') format("truetype");
	}
	@page {
		margin: 0;
	}
	html, body {
		margin: 0;
		padding: 0;
		width: 100%;
		font-family: 'Poppins-Regular';
		background: #f3f1ff;
	}
	.front-page, .page {
		width: 100%;
		max-width: <?= $width ?>pt;
		height: <?= $height ?>pt;
		position: relative;
		padding: 0;
		margin: 0 auto;
		overflow: hidden;
	}
	.background-image {
		width: 100%;
	}
	.background-image img {
		width: 100%;
		height: 100%;
		display: block;
	}
	/* Front Page */
	.front-page .info {
		position: absolute;
		top: 14%;
		left: 20pt;
		right: 20pt;
		text-align: center;
	}
	.front-page .cover {
		position: absolute;
		bottom: 12%;
		left: 50%;
		transform: translateX(-50%);
		text-align: center;
		width: 50%;
	}
	.front-page .cover .cover-image {
		border: 2.25pt solid #F8DA5B;
		border-radius: 7.5pt;
		background: #F8DA5B;
	}
	.front-page .cover .cover-image img {
		width: 100%;
		border-radius: 7.5pt;
		display: block;
	}
	.front-page .cover .author-image {
		position: absolute;
		left: 50%;
		transform: translate(-50%, -50%);
		border: 2.25pt solid #F8DA5B;
		border-radius: 50%;
		width: 90pt;
		height: 90pt;
		background: #F8DA5B;
		overflow: hidden;
	}
	.front-page .cover .author-image img {
		width: 100%;
		height: 100%;
		border-radius: 50%;
		display: block;
	}
	.front-page .author-name, .front-page .book-name {
		font-size: 18pt;
		font-weight: 800;
		font-family: 'Poppins-Bold';
		margin: 0;
		padding: 0;
		display: block;
		line-height: 1.2;
	}
	.front-page .author-of {
		font-size: 12pt;
		font-weight: 400;
		font-family: 'Poppins-Regular';
		margin: 6pt 0;
		display: block;
		line-height: 1.2;
	}
	.front-page .book-sku {
		color: #fff;
		position: absolute;
		bottom: 30pt;
		left: 30pt;
		font-size: 5pt;
	}

	.page .author-image {
		position: absolute;
		left: 2.85%;
		top: 26.15%;
		width: 27.95%;
		height: 18.63%;
		border: 2pt solid #b5abdf;
		border-radius: 50%;
		background: #b5abdf;
		overflow: hidden;
	}
	.page .author-image img {
		width: 100%;
		height: 100%;
		border-radius: 50%;
		display: block;
	}
	.page .author-name {
		position: absolute;
		top: 47.2%;
		left: 2.3%;
		width: 30%;
		text-align: center;
		color: #1F1854;
		font-family: 'Poppins-Bold';
		font-weight: 800;
		line-height: 1.25;
		margin: 0;
		padding: 0;
	}
	.page .cover {
		position: absolute;
		top: 56.65%;
		left: 3.4%;
		width: 25.25%;
		height: 25.3%;
		text-align: center;
	}
	.page .cover .cover-image {
		width: 100%;
		height: 100%;
		border: 2pt solid #b5abdf;
		border-radius: 7.5pt;
		background: #b5abdf;
		overflow: hidden;
	}
	.page .cover .cover-image img {
		width: 100%;
		height: 100%;
		border-radius: 6pt;
		display: block;
	}
	.page .book-name {
		position: absolute;
		top: 83.6%;
		left: 2.0%;
		width: 28.9%;
		text-align: center;
		color: #1F1854;
		font-family: 'Poppins-Bold';
		font-weight: 800;
		line-height: 1.25;
		margin: 0;
		padding: 0;
	}
	.page .book-sku {
		color: #fff;
		position: absolute;
		bottom: 30pt;
		right: 30pt;
		font-size: 5pt;
	}
	.pagebreak {
		page-break-after: always;
		/* page-break-inside: avoid; */
	}
	b {
		font-family: 'Poppins-Bold';
		font-weight: 800;
	}
	.bleed {
		position: absolute;
		top: <?= 2 * 14.1732 ?>pt;
		left: <?= 2 * 14.1732 ?>pt;
		right: <?= 2 * 14.1732 ?>pt;
		bottom: <?= 2 * 14.1732 ?>pt;
		border: 0px solid #000;
	}
	@media (max-width: 575px) {
		.front-page, .page {
			height: auto !important;
		}
		.background-image img {
			width: 100%;
			height: auto !important;
		}
		.front-page .cover .author-image {
			width: 21vw !important;
			height: 21vw !important;
		}
		.front-page .author-name, .front-page .book-name {
			font-size: 4.2vw !important;
			line-height: 1.2 !important;
		}
		.front-page .author-of {
			font-size: 2.8vw !important;
			margin: 2vw 0 !important;
		}
		.page .author-name {
			font-size: 2.4vw !important;
		}
		.page .book-name {
			font-size: 2.2vw !important;
		}
	}
	</style>
</head>
<body>
	<?php

		$author_font_size = '10pt';
		if (strlen($author_name) > 20) {
			$author_font_size = '9pt';
		}
		if (strlen($author_name) > 32) {
			$author_font_size = '8pt';
		}
		if (strlen($author_name) > 50) {
			$author_font_size = '7pt';
		}

		$book_font_size = '9.5pt';
		if (strlen($book_name) > 24) {
			$book_font_size = '8.5pt';
		}
		if (strlen($book_name) > 38) {
			$book_font_size = '7.5pt';
		}
		if (strlen($book_name) > 55) {
			$book_font_size = '7pt';
		}
	?>
	<!-- front page -->
	<div class="front-page">
		<div class="background-image">
			<img src="<?= $front_page ?>" alt="..." />
		</div>
		<!-- <div class="info">
			<p class="author-name" style="font-size: <?= $author_font_size ?>;"><?= $author_name ?></p>
			<p class="author-of"><?=_li('Author_of')?></p>
			<p class="book-name" style="font-size: <?= $book_font_size ?>;"><?= $book_name ?></p>
		</div> -->
		<!-- <div class="cover">
			<div class="cover-image">
				<img src="<?= $cover_image ?>" alt="..." />
			</div>
			<div class="author-image">
				<img src="<?= $author_image ?>" alt="..." />
			</div>
		</div> -->
		<!-- <div class="book-sku"><?=$book_id?></div> -->
		<div class="bleed"></div>
	</div>
	<div class="pagebreak"></div>
	<!-- page -->
	<?php for ($i = 1; $i < 7; $i++) { ?>
	<div class="page">
		<div class="background-image">
			<img src="<?= ${'page_' . $i} ?>" alt="..." />
		</div>
		<div class="author-image">
			<img src="<?= $author_image ?>" alt="..." />
		</div>
		<div class="author-name" style="font-size: <?= $author_font_size ?>;">
			<?= $author_name ?>
		</div>
		<div class="cover">
			<div class="cover-image">
				<img src="<?= $cover_image ?>" alt="..." />
			</div>
		</div>
		<div class="book-name" style="font-size: <?= $book_font_size ?>;">
			<?= $book_name ?>
		</div>
		<div class="book-sku"><?=$book_id?></div>
		<div class="bleed"></div>
	</div>
	<?php if ($i !== 6) { ?>
		<div class="pagebreak"></div>
	<?php } ?>
	<?php } ?>
</body>
</html>
