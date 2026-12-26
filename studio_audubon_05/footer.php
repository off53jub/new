	<footer>
	  <div class="footer-top">
	    <div class="footer-inner flex">
	      <div class="footer-logo">
	        <a href="<?php echo esc_url(home_url('/')); ?>"><img
	            src="<?php echo get_template_directory_uri(); ?>/images/footer_logo.png"></a>

	        <div class="footer-sns">
	          <?php audubon_render_sns_links(); ?>
	        </div>
 	        <p>俳優及び文化人マネジメント・舞台公演・イベント企画制作<span class="spacer"></span>〒150-0011 東京都渋谷区東2-22-3 イーストプラス006<span class="spacer"></span>TEL:03-3473-7373
	        </p>
	      </div>
	    </div>
	  </div>
	  <div class="footer-bottom">
	    <div class="footer-inner align-center">
	      <p id="privacy-policy" class="pr-30"><a href="<?php echo esc_url( home_url( '/privacy-policy' ) ); ?>">Privacy Policy</a></p>
	      <p id="copyright">&copy;&nbsp;<?php echo esc_html( date_i18n( 'Y' ) ); ?>&nbsp;studio&nbsp;audubon.&nbsp;All&nbsp;Rights&nbsp;Reserved.</p>
	    </div>
	  </div>
	</footer>
	</div>
	<?php wp_footer(); ?>
	</body>

	</html>