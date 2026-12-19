<?php

// ------------------auto-generated---------------------

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_sanitize_html_kses' ) ) :
	function wp_sanitize_html_kses( $content, $allowed_html, $allowed_protocols = array() ) {
		global $wp_kses_operating_mode;
	
		$specified_allowed_html = $allowed_html;
	
		$allowed_protocols = empty( $allowed_protocols )
			? wp_allowed_protocols()
			: $allowed_protocols;
	
		// Preserve legacy behavior of stripping unwanted C0 control characters.
		$content = preg_replace( '/[\x01-\x08\x0B\x0C\x0E-\x1F]/', '', $content );
	
		/*
		 * Call legacy pre-kses filters that might have been added by plugins.
		 *
		 * Also set the operating mode to bypass the pre-filters from the legacy
		 * implementation of `wp_kses()`, as these filters are now run in-band
		 * during the processing of the input document.
		 */
		try {
			$previous_kses_mode     = $wp_kses_operating_mode;
			$wp_kses_operating_mode = 'html-api';
			$content                = wp_kses_hook( $content, $specified_allowed_html, $allowed_protocols );
		} finally {
			$wp_kses_operating_mode = $previous_kses_mode;
		}
	
		$allowed_html = is_array( $allowed_html )
			? $allowed_html
			: wp_kses_allowed_html( $allowed_html );
	
		/*
		 * The explanation for this call is that “the quoting from `preg_replace(//e)`
		 * requires” it, but this version of `wp_kses()` doesn’t rely on PCRE functions
		 * to parse HTML. Given that this corrupts text, it will be skipped.
		 */
		//$content = wp_kses_stripslashes( $content );
	
		$processor = new class( $content, $specified_allowed_html, $allowed_html, $allowed_protocols, wp_kses_uri_attributes() ) extends WP_HTML_Tag_Processor {
			/**
			 * An array of allowed HTML elements and attributes, or a context name such as 'post'.
			 *
			 * It’s important to store this alongside the resolved allowable HTML because some
			 * filters in some plugins look for the string values, e.g. for “post” instead of
			 * the resolved array, and apply logic based on that context.
			 *
			 * @see wp_kses_allowed_html() for the list of accepted context names.
			 * @see self::$allowed_html for the resolved array of allowable HTML elements and attributes.
			 *
			 * @since 7.2.0
			 *
			 * @var array[]|string
			 */
			private $specified_allowed_html;
	
			/**
			 * An array of allowed HTML elements and attributes.
			 *
			 * This array of allowable HTML elements and attributes is resolved from the value provided
			 * to the sanitizer function. It’s resolved at the start to avoid repeatedly calling the
			 * filter stack and array-merging computations. However, it’s still necessary to carry along
			 * the provided context so that filters expecting the array-or-string version continue to
			 * operate properly.
			 *
			 * @see self::$specified_allowed_html
			 *
			 * @since 7.2.0
			 *
			 * @var array[]
			 */
			private $allowed_html;
	
			/**
			 * Array of allowed URL protocols.
			 *
			 * @see \wp_allowed_protocols()
			 *
			 * @since 7.2.0
			 *
			 * @var string[]
			 */
			private $allowed_protocols;
	
			/**
			 * List of attributes whose values are expected to be considered URLs.
			 *
			 * @see \wp_kses_uri_attributes()
			 *
			 * @since 7.2.0
			 *
			 * @var string[]
			 */
			private $uri_attributes;
	
			/**
			 * Tracks balanced tags when inside foreign content.
			 *
			 * @since 7.2.0
			 *
			 * @var string[]
			 */
			private $foreign_content_stack = array();
	
			/**
			 * Tracks how deeply into a MathML ANNOTATION-XML element the current token is;
			 * an optimization to avoid checking up the open-element stack on every token.
			 *
			 * @since 7.2.0
			 *
			 * @var int
			 */
			private $math_annotation_xml_depth = 0;
	
			/**
			 * Tracks, for each TEMPLATE element open in the output, whether a browser parses
			 * its contents in the "in column group" insertion mode, which ignores the start
			 * tags of special atomic elements.
			 *
			 * Each entry is `null` until the first start tag written into the template decides
			 * it: a COL element starts a column group, while most other start tags start other
			 * insertion modes, none of which ignore these start tags.
			 *
			 * @since 7.2.0
			 *
			 * @var array<bool|null>
			 */
			private $template_column_groups = array();
	
			/**
			 * Constructor function, used internally.
			 *
			 * @since 7.2.0
			 * @access private
			 *
			 * @param string         $html                   Content to filter.
			 * @param array[]|string $specified_allowed_html Context passed into sanitizer.
			 * @param array[]        $allowed_html           Resolved allowable HTML.
			 * @param string[]       $allowed_protocols      Resolved allowable protocols.
			 * @param string[]       $uri_attributes         Resolved URI attributes.
			 */
			public function __construct( $html, $specified_allowed_html, $allowed_html, $allowed_protocols, $uri_attributes ) {
				parent::__construct( $html );
	
				$this->specified_allowed_html = $specified_allowed_html;
				$this->allowed_html           = $allowed_html;
				$this->allowed_protocols      = $allowed_protocols;
				$this->uri_attributes         = $uri_attributes;
			}
	
			/**
			 * Returns the raw byte-span of the currently-matched token,
			 * assuming that the parser is matched on a token.
			 *
			 * @since 7.2.0
			 * @access private
			 *
			 * @return WP_HTML_Span|null
			 */
			private function get_span() {
				$this->set_bookmark( 'here' );
	
				if ( ! isset( $this->bookmarks['here'] ) ) {
					return null;
				}
	
				return $this->bookmarks['here'];
			}
	
			/**
			 * Returns a representation of the given substring of input HTML text content where the
			 * character references are normalized and unescaped syntax characters are escaped.
			 *
			 * @since 7.2.0
			 * @access private
			 * @ignore
			 *
			 * @param 'data'|'attribute' $context Apply decoding rules pertaining to the appropriate context.
			 * @param string             $html    Raw HTML document containing the referenced text content.
			 * @param int                $start   The text span starts here.
			 * @param int                $length  The text span extends this many bytes.
			 * @return string Normalized text node content.
			 */
			private static function normalize_text( string $context, string $html, int $start, int $length ): string {
				$output     = '';
				$ref_length = 0;
				$at         = $start;
				$was_at     = $start;
				$end        = $start + $length;
	
				while ( $at < $end ) {
					$next_at = $at + strcspn( $html, '&', $at, $end - $at );
					if ( $next_at >= $end ) {
						break;
					}
	
					$decoded = WP_HTML_Decoder::read_character_reference( $context, $html, $next_at, $ref_length );
	
					/**
					 * Decoding past the end of the text span might return a different decode than
					 * one which decodes a truncated string.
					 *
					 * In the cases of a failure to decode, the length of seven bytes comes from the
					 * fact that the longest matchable named character references containing no
					 * semicolons are seven ASCII bytes long. It’s exactly these situations within
					 * attributes where the following character might impact what’s decoded; this is
					 * what {@see WP_HTML_Decoder::read_character_reference()} might see since it
					 * doesn’t allow specifying a final offset at which to stop searching.
					 *
					 * Therefore, if a match failed within that distance from the end inside an HTML
					 * attribute’s value, then it is best to cut off the trailing part of the input
					 * and normalize that separately.
					 *
					 * Example:
					 *
					 *     '&middot=' is rejected when the length is seven because the following '='
					 *                is not unambiguous. However, that '=' was not part of the span
					 *                of text to decode.
					 *
					 *     '&middot' on the other hand, has no ambiguous follower, and will thus be
					 *               decoded in attribute value contexts.
					 */
					$remaining_length = $start + $length - $next_at;
					if (
						$end < strlen( $html ) &&
						(
							( null !== $decoded && $ref_length > $remaining_length ) ||
							( null === $decoded && 'attribute' === $context && $remaining_length <= 7 )
						)
					) {
						$output .= substr( $html, $was_at, $next_at - $was_at );
						$output .= self::normalize_text( $context, substr( $html, $next_at, $remaining_length ), 0, $remaining_length );
						$was_at  = $end;
						break;
					}
	
					/*
					 * Failure to decode implies that there’s an unescaped AMPERSAND character; escape it.
					 */
					if ( null === $decoded ) {
						$output .= substr( $html, $was_at, $next_at - $was_at );
						$output .= '&amp;';
						$at      = $next_at + 1;
						$was_at  = $at;
						continue;
					}
	
					$has_semicolon = ';' === $html[ $next_at + $ref_length - 1 ];
	
					if ( '#' === $html[ $next_at + 1 ] ) {
						/*
						 * Given that the character decoded at least partially, there are
						 * certain guarantees on the syntax forms here. The only exceptions
						 * are where the decoder returns U+FFFD because the digits failed
						 * to represent a valid code point.
						 */
						$digits_end     = $next_at + $ref_length - ( $has_semicolon ? 1 : 0 );
						$hex_sigil      = $html[ $next_at + 2 ];
						$is_hex         = 'x' === $hex_sigil || 'X' === $hex_sigil;
						$digits_at      = $next_at + ( $is_hex ? 3 : 2 );
						$zero_count     = strspn( $html, '0', $digits_at, $digits_end - $digits_at );
						$non_zero_start = $digits_at + $zero_count;
						$digit_count    = $digits_end - $non_zero_start;
						$has_no_lowers  = strcspn( $html, 'abcdef', $digits_at + $zero_count, $digit_count ) === $digit_count;
	
						/*
						 * Only an actual numeric character reference indicating U+FFFD should be retained;
						 * other malformed sequences should actually receive the U+FFFD in the output.
						 */
						if (
							"\u{FFFD}" === $decoded &&
							( 0 === $digit_count || 0 !== substr_compare( $html, $is_hex ? 'FFFD' : '65533', $digits_at + $zero_count, $digit_count, true ) )
						) {
							$output .= substr( $html, $was_at, $next_at - $was_at );
							$output .= "\u{FFFD}";
							$at      = $next_at + $ref_length;
							$was_at  = $at;
							continue;
						}
	
						// Fully-normalized numeric character references may be passed through.
						if ( 0 === $zero_count && $has_semicolon && ( ! $is_hex || ( 'x' === $hex_sigil && $has_no_lowers ) ) ) {
							$at = $next_at + $ref_length;
							continue;
						}
	
						// Otherwise rebuild them.
						$sigil   = $is_hex ? 'x' : '';
						$digits  = strtoupper( substr( $html, $digits_at + $zero_count, $digit_count ) );
						$output .= substr( $html, $was_at, $next_at - $was_at );
						$output .= "&#{$sigil}{$digits};";
						$at      = $next_at + $ref_length;
						$was_at  = $at;
						continue;
					}
	
					// Semicolon-terminated named character references may pass through.
					if ( $has_semicolon ) {
						$at = $next_at + $ref_length;
						continue;
					}
	
					// Otherwise add the missing semicolon.
					$output .= substr( $html, $was_at, $next_at + $ref_length - $was_at );
					$output .= ';';
					$at      = $next_at + $ref_length;
					$was_at  = $at;
				}
	
				if ( $start === $was_at ) {
					$output = substr( $html, $start, $length );
				} elseif ( $was_at < $end ) {
					$output .= substr( $html, $was_at, $end - $was_at );
				}
	
				return strtr(
					$output,
					'attribute' === $context
						? array(
							'<' => '&lt;',
							'>' => '&gt;',
							'"' => '&quot;',
							"'" => '&apos;',
						)
						: array(
							'<' => '&lt;',
							'>' => '&gt;',
						)
				);
			}
	
			/**
			 * Indicates if the currently-matched token, given the parsed context, would require more
			 * complicated parsing rules to proceed without risking escape from foreign content.
			 *
			 * @since 7.2.0
			 * @access private
			 *
			 * @param bool $is_inside_mathml_text_integration_point Whether the token is inside a MathML text integration point.
			 * @param bool $is_inside_svg_html_integration_point    Whether the token is inside an SVG HTML integration point.
			 * @return bool Whether the current token risks escaping foreign content.
			 */
			private function could_escape_foreign_content( bool $is_inside_mathml_text_integration_point, bool $is_inside_svg_html_integration_point ): bool {
				$token_name   = $this->get_token_name();
				$is_closer    = $this->is_tag_closer();
				$namespace    = $this->get_namespace();
				$self_closing = ! $is_closer && $this->has_self_closing_flag();
	
				if ( ! $is_closer && $is_inside_svg_html_integration_point ) {
					return true;
				}
	
				/*
				 * These two elements are excepted in HTML from the normal processing
				 * rules because they function in similar ways to character data.
				 *
				 * > The mglyph element is used to represent non-standard characters or
				 * > symbols by images; the malignmark element establishes an alignment
				 * > point for use within table constructs, and is otherwise invisible.
				 *
				 * They must contain no elements, so only allow self-closing tags.
				 */
				if ( ! $is_closer && $is_inside_mathml_text_integration_point ) {
					return ! ( $self_closing && ( 'MGLYPH' === $token_name || 'MALIGNMARK' === $token_name ) );
				}
	
				if (
					! $is_closer &&
					'FONT' === $token_name &&
					(
						null !== $this->get_attribute( 'color' ) ||
						null !== $this->get_attribute( 'face' ) ||
						null !== $this->get_attribute( 'size' )
					)
				) {
					return true;
				}
	
				if (
					! $is_closer &&
					in_array(
						$token_name,
						array(
							'B',
							'BIG',
							'BLOCKQUOTE',
							'BODY',
							'BR',
							'CENTER',
							'CODE',
							'DD',
							'DIV',
							'DL',
							'DT',
							'EM',
							'EMBED',
							'H1',
							'H2',
							'H3',
							'H4',
							'H5',
							'H6',
							'HEAD',
							'HR',
							'I',
							'IMG',
							'LI',
							'LISTING',
							'MENU',
							'META',
							'NOBR',
							'OL',
							'P',
							'PRE',
							'RUBY',
							'S',
							'SMALL',
							'SPAN',
							'STRONG',
							'STRIKE',
							'SUB',
							'SUP',
							'TABLE',
							'TT',
							'U',
							'UL',
							'VAR',
						),
						true
					) ||
					(
						$is_closer &&
						in_array(
							$token_name,
							array(
								'BR',
								'P',
							),
							true
						)
					)
				) {
					return true;
				}
	
				if ( 'math' === $namespace && ! $is_closer && ! $self_closing ) {
					$encoding = $this->get_attribute( 'encoding' );
					if (
						'ANNOTATION-XML' === $token_name &&
						is_string( $encoding ) &&
						(
							0 === strcasecmp( $encoding, 'text/html' ) ||
							0 === strcasecmp( $encoding, 'application/xhtml+xml' )
						)
					) {
						return true;
					}
	
					/*
					 * When SVG becomes a direct descendant of a MathML ANNOTATION-XML,
					 * the namespace remains `math` but there could be an SVG element
					 * with an HTML integration point. Conservatively reject any child
					 * SVG element inside a MathML ANNOTATION-XML to prevent this.
					 */
					if ( 'SVG' === $token_name && $this->math_annotation_xml_depth > 0 ) {
						return true;
					}
				}
	
				return false;
			}
	
			/**
			 * Indicates if a given string contains text that would parse as a block delimiter.
			 *
			 * @since 7.2.0
			 * @access private
			 *
			 * @param string $text Text to check for a block comment delimiter.
			 * @return bool Whether a block comment delimiter of any kind was found in the given string.
			 */
			private static function contains_a_block_delimiter( string $text ): bool {
				if ( '' === $text ) {
					return false;
				}
	
				$processor = new WP_Block_Processor( $text );
	
				return $processor->next_delimiter();
			}
	
			/**
			 * Finds the next token, first telling the tokenizer which special atomic elements a
			 * browser would insert from their start tags, given the output written so far.
			 *
			 * Where a browser ignores one of these start tags, it parses what follows as markup
			 * instead of as the element's text, so it must be sanitized as markup.
			 *
			 * @since 7.2.0
			 * @access private
			 *
			 * @return bool Whether a token was parsed.
			 */
			public function next_token(): bool {
				$this->inserts_special_atomic_elements = true !== end( $this->template_column_groups );
	
				return parent::next_token();
			}
	
			/**
			 * Records how a start tag written to the output affects the parsing of special
			 * atomic elements in a browser.
			 *
			 * @since 7.2.0
			 * @access private
			 *
			 * @param string $token_name Name of the start tag written to the output.
			 * @param string $token_namespace Namespace of the start tag.
			 * @phpstan-param non-falsy-string $token_name
			 * @phpstan-param non-falsy-string $token_namespace
			 */
			private function note_written_start_tag( string $token_name, string $token_namespace ): void {
				$innermost = count( $this->template_column_groups ) - 1;
				if ( $innermost < 0 || null !== $this->template_column_groups[ $innermost ] ) {
					return;
				}
	
				// These start tags are processed without deciding how the template contents are parsed.
				if (
					'html' === $token_namespace &&
					in_array( $token_name, array( 'BASE', 'BASEFONT', 'BGSOUND', 'LINK', 'META', 'NOFRAMES', 'SCRIPT', 'STYLE', 'TEMPLATE', 'TITLE' ), true )
				) {
					return;
				}
	
				$this->template_column_groups[ $innermost ] = 'html' === $token_namespace && 'COL' === $token_name;
			}
	
			/**
			 * Returns a sanitized copy of the input HTML.
			 *
			 * @since 7.2.0
			 * @access private
			 *
			 * @return string Sanitized copy of given input HTML.
			 */
			public function sanitize() {
				$template_depth            = 0;
				$output                    = '';
				$input_special_newline_at  = PHP_INT_MIN;
				$special_newline_at        = PHP_INT_MIN;
				$foreign_content_starts_at = PHP_INT_MAX;
				$open_blocks               = array();
				$open_blocks_at            = array();
				$foreign_closed_blocks     = array();
	
				$is_in_mathml_text_integration_point = false;
				$is_in_svg_html_integration_point    = false;
	
				/**
				 * These are treated as void elements inside the HTML API
				 * due to the special handling of their inner text content.
				 */
				$special_atomic_elements = array(
					'IFRAME',
					'NOEMBED',
					'NOFRAMES',
					'SCRIPT',
					'STYLE',
					'TEXTAREA',
					'TITLE',
					'XMP',
				);
	
				while ( $this->next_token() ) {
					$token_name = $this->get_token_name();
					$token_type = $this->get_token_type();
					$namespace  = $this->get_namespace();
					$is_closer  = $this->is_tag_closer();
					$here       = $this->get_span();
	
					if ( ! $is_closer && 'html' === $namespace && ( 'PRE' === $token_name || 'LISTING' === $token_name ) ) {
						$input_special_newline_at = $here->start + $here->length;
					}
	
					/*
					 * Prevent allowing NOSCRIPT elements whose parsing rules change
					 * based on whether the scripting flag is enabled in a browser.
					 * Rely on trusted inputs for producing the appropriate NOSCRIPT
					 * content, and prevent untrusted inputs from generating it.
					 */
					if ( 'NOSCRIPT' === $token_name && ! $is_closer ) {
						break;
					}
	
					/*
					 * Output should only ever render inside a BODY element or its
					 * descendants, where FRAMESET is ignored. Prevent untrusted
					 * sources from creating these tags to avoid further confusion.
					 */
					if ( 'FRAMESET' === $token_name && 'html' === $namespace ) {
						continue;
					}
	
					/*
					 * PLAINTEXT is unique in that it changes the tokenization. Everything in
					 * a document following the PLAINTEXT opening tag is interpreted as character
					 * data, meaning there are no more tags, comments, or anything. Because of
					 * this, it is the only element without a closing tag.
					 *
					 * Because of its unique role, it’s risky to leave in place because very few
					 * parsers are going to recognize the tag and properly switch modes for the
					 * rest of the document. Instead, the PLAINTEXT tag is removed and its content
					 * is re-written as an escaped text node.
					 *
					 * This changes the structure of the document, because no PLAINTEXT element
					 * will appear, and it won’t be possible to style its contents, but the element
					 * is discouraged anyway and should not be allowed from untrusted inputs.
					 */
					if ( 'PLAINTEXT' === $token_name && 'html' === $namespace && ! $is_closer ) {
						if ( $template_depth > 0 && ! isset( $this->allowed_html['template'] ) ) {
							break;
						}
	
						$text = substr( $this->html, $here->start + $here->length );
	
						$needs_special_newline = (
							strlen( $output ) === $special_newline_at &&
							1 === strspn( $text, "\n\r", 0, 1 )
						);
	
						if ( $needs_special_newline ) {
							$output .= "\n";
						}
	
						$output .= strtr(
							$text,
							array(
								"\x00" => "\u{FFFD}",
								"\r\n" => "\n",
								"\r"   => "\n",
								'<'    => '&lt;',
								'&'    => '&amp;',
								'>'    => '&gt;',
							)
						);
	
						break;
					}
	
					$is_in_text_integration_point = (
						$is_in_mathml_text_integration_point ||
						( ! $is_closer && $is_in_svg_html_integration_point )
					);
	
					$text = ( '#text' !== $token_type ) ? $this->get_modifiable_text() : '';
	
					/*
					 * Enter the foreign content and change the parsing namespace
					 * so that the parser recognizes real self-closing elements.
					 */
					$is_svg_or_math        = 'MATH' === $token_name || 'SVG' === $token_name;
					$has_self_closing_flag = ! $is_closer && $this->has_self_closing_flag();
					if ( $is_svg_or_math && ! $is_closer && 'html' === $namespace ) {
						$this->change_parsing_namespace( strtolower( $token_name ) );
						$namespace = $this->get_namespace();
					}
	
					if ( 'html' !== $namespace && '#tag' === $token_type ) {
						/*
						 * Ensure that only well-formed foreign content is allowed.
						 * Since un-balanced closing tags might implicitly close the
						 * open foreign-content element, these must be rejected.
						 */
						if ( $is_closer ) {
							$open_element = array_pop( $this->foreign_content_stack );
							if ( null === $open_element || $token_name !== $open_element ) {
								break;
							}
	
							if ( 'math' === $namespace && 'ANNOTATION-XML' === $open_element ) {
								--$this->math_annotation_xml_depth;
							}
	
							/*
							 * Reset the foreign content tracker so it doesn’t truncate
							 * unintentionally after foreign content has properly closed.
							 */
							if ( empty( $this->foreign_content_stack ) ) {
								$foreign_content_starts_at = PHP_INT_MAX;
							}
						} else {
							/*
							 * Track the opening of the last transition into foreign
							 * content so that it can be discarded when encountering
							 * tags that would require more substantial parsing.
							 */
							if ( empty( $this->foreign_content_stack ) ) {
								$foreign_content_starts_at = strlen( $output );
							}
	
							$this->foreign_content_stack[] = $token_name;
	
							if ( 'math' === $namespace && 'ANNOTATION-XML' === $token_name ) {
								++$this->math_annotation_xml_depth;
							}
						}
					}
	
					if ( 'TEMPLATE' === $token_name && 'html' === $namespace && ! $is_closer ) {
						++$template_depth;
						$this->template_column_groups[] = null;
					}
	
					$skip_token = (
						(
							$template_depth > 0 &&
							! isset( $this->allowed_html['template'] )
						) ||
						(
							! empty( $this->foreign_content_stack ) &&
							! isset( $this->allowed_html[ strtolower( $this->foreign_content_stack[0] ) ] )
						)
					);
	
					switch ( $token_type ) {
						case '#text':
							if ( $skip_token ) {
								break;
							}
	
							$text = self::normalize_text( 'data', $this->html, $here->start, $here->length );
							$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
	
							/*
							 * A PRE or LISTING element consumes a leading newline even if stripped from the
							 * output, so detect and remove one, remembering the original leading newline.
							 */
							$special_newline = "\n";
							if ( $here->start === $input_special_newline_at ) {
								$starting_char  = $text[0] ?? '';
								$newline_length = 1;
								if ( '&' === $starting_char ) {
									$starting_char = WP_HTML_Decoder::read_character_reference( 'data', $text, 0, $newline_length );
								}
	
								if ( "\n" === $starting_char ) {
									$special_newline = substr( $text, 0, $newline_length );
									$text            = substr( $text, $newline_length );
								}
							}
	
							$text = ( 'html' === $namespace || $is_in_text_integration_point )
								? str_replace( "\x00", '', $text )
								: str_replace( "\x00", "\u{FFFD}", $text );
	
							if ( strlen( $output ) === $special_newline_at && strlen( $text ) > 0 ) {
								$starting_char = $text[0];
								if ( '&' === $starting_char ) {
									$starting_char = WP_HTML_Decoder::read_character_reference( 'data', $text );
								}
	
								if ( 1 === strspn( $starting_char, "\r\n", 0, 1 ) ) {
									$output .= $special_newline;
								}
							}
	
							$output .= $text;
							break;
	
						/*
						 * Untrusted sources should not be creating these kinds of tokens,
						 * so remove them entirely from the output.
						 */
						case '#doctype':
						case '#presumptuous-tag':
						case '#processing-instruction':
							break;
	
						/*
						 * It’s questionable whether these should be allowed through, but
						 * the legacy behavior supports it. Therefore, allow them as long
						 * as they don’t contain potentially confusing syntax characters.
						 */
						case '#funky-comment':
							if ( ! $skip_token && ! str_contains( $text, '<' ) ) {
								$output .= substr( $this->html, $here->start, $here->length );
							}
							break;
	
						/*
						 * `wp_kses()` runs iteratively on the content inside of these tokens,
						 * but the content is benign in a browser.
						 */
						case '#comment':
							if ( $skip_token ) {
								break;
							}
	
							/*
							 * There are several kinds of malformed HTML which are handled by interpreting
							 * them as HTML comments. For example, `<?>` is called a “bogus comment” by the
							 * HTML specification, but when loaded by a browser is equivalent to `<!--?-->`.
							 * In this way, interacting with the DOM via JavaScript differs from handling
							 * the textual representation of a page in PHP.
							 *
							 * Ignore these non-normative comment forms to protect downstream parsers which
							 * might not be expecting their kinds of syntax. This prevents mis-parses for
							 * code which over-simplifies HTML parsing.
							 */
							if ( WP_HTML_Tag_Processor::COMMENT_AS_HTML_COMMENT !== $this->get_comment_type() ) {
								break;
							}
	
							// Apply special filtering for block comment delimiters with JSON attributes.
							$comment = substr( $this->html, $here->start, $here->length );
	
							/*
							 * A comment like `<!-- notes --!>` still appears as a normative HTML comment,
							 * but as an incorrectly-closed comment. Ignore these as well, as part of only
							 * allowing normative comment contents.
							 */
							$was_incorrectly_closed = '!' === $comment[ strlen( $comment ) - 2 ];
							if ( $was_incorrectly_closed ) {
								break;
							}
	
							$block_processor = new WP_Block_Processor( $comment );
							if ( $block_processor->next_token() && ! $block_processor->is_html() ) {
								$block_type          = $block_processor->get_block_type();
								$implicit_block_type = str_starts_with( $block_type, 'core/' )
									? substr( $block_type, /* 'core/' */ 5 )
									: $block_type;
	
								switch ( $block_processor->get_delimiter_type() ) {
									// Track when blocks open and when they don’t self-close.
									case WP_Block_Processor::OPENER:
										$open_blocks[]    = $implicit_block_type;
										$open_blocks_at[] = strlen( $output );
										break;
	
									// Track when blocks close.
									case WP_Block_Processor::CLOSER:
										if ( empty( $open_blocks ) ) {
											break 2;
										}
	
										/*
										 * The default parser closes any open block, even when
										 * the names don’t match. Preserve this behavior here
										 * to avoid differences in sanitization and parsing.
										 */
										$closed_block    = array_pop( $open_blocks );
										$closed_block_at = array_pop( $open_blocks_at );
	
										if ( 'html' !== $namespace && $closed_block_at < $foreign_content_starts_at ) {
											$foreign_closed_blocks[] = $closed_block;
										}
								}
	
								// Filter block attributes for opening delimiters.
								$attributes = $block_processor->allocate_and_return_parsed_attributes();
								$voider     = WP_Block_Processor::VOID === $block_processor->get_delimiter_type() ? '/' : '';
								if ( $block_processor->opens_block() ) {
									if ( isset( $attributes ) ) {
										$attributes = filter_block_kses_value(
											$attributes,
											$this->specified_allowed_html,
											$this->allowed_protocols,
											array( 'blockName' => $block_type )
										);
									}
								}
	
								// Fully normalize all block delimiters: name, whitespace, attributes, flags.
								if ( WP_Block_Processor::CLOSER === $block_processor->get_delimiter_type() ) {
									$text = " /wp:{$implicit_block_type} ";
								} elseif ( ! empty( $attributes ) ) {
									$serialized_attributes = serialize_block_attributes( $attributes );
	
									$text = " wp:{$implicit_block_type} {$serialized_attributes} {$voider}";
								} else {
									$text = " wp:{$implicit_block_type} {$voider}";
								}
							}
	
							/*
							 * Legacy `wp_kses()` recursively calls itself on the contents of comments.
							 * Since comment content is not escaped, this changes the meaning of those
							 * comments when parsed. Still, code often expects to find tag-like syntax
							 * only when they are real tags. This legacy defect is preserved to avoid
							 * presenting content that downstream parsers might misinterpret as markup.
							 */
							$text = strtr( $text, array( '<' => '&lt;' ) );
	
							$output .= "<!--{$text}-->";
							break;
	
						/*
						 * True CDATA sections only exist within embedded SVG and MathML content,
						 * where they represent text data without any escaping. However, because
						 * parsers tend to vary on how to parse these, for untrusted inputs,
						 * rewrite all CDATA sections as normal escaped text.
						 */
						case '#cdata-section':
							if ( ! $skip_token ) {
								$output .= strtr(
									$text,
									array(
										"\x00" => "\u{FFFD}",
										'<'    => '&lt;',
										'&'    => '&amp;',
										'>'    => '&gt;',
									)
								);
							}
	
							break;
	
						case '#tag':
							/*
							 * Any failures inside foreign content should return the part of
							 * the post processed up until the entrance of the foreign content.
							 * This is necessary because it’s only inside foreign content that
							 * the self-closing flag indicates a self-closing element.
							 *
							 * While the HTML Processor can enter into SVG and MATH and track
							 * when they close, it’s substantially more complicated and requires
							 * considerable accounting. To avoid all of that, and to accept the
							 * kind of content that is nominal and safe, track only when the
							 * next tag _could_ lead to implicit changing of the parsing namespace
							 * or insertion mode.
							 */
							if (
								'html' !== $namespace &&
								$this->could_escape_foreign_content(
									$is_in_mathml_text_integration_point,
									$is_in_svg_html_integration_point
								)
							) {
								break 2;
							}
	
							if ( $skip_token ) {
								break;
							}
	
							$tag_name = strtolower( $token_name );
	
							// Skip unallowed elements by tag name
							if ( ! isset( $this->allowed_html[ $tag_name ] ) ) {
								break;
							}
	
							if ( $is_closer ) {
								$output .= "</{$tag_name}>";
								break;
							}
	
							$is_special_atomic_element = (
								'html' === $namespace &&
								in_array( $token_name, $special_atomic_elements, true )
							);
	
							// A browser ignores this start tag, so leave it out; its contents were parsed as markup.
							if (
								$is_special_atomic_element &&
								true !== $this->inserts_special_atomic_elements &&
								$token_name !== $this->inserts_special_atomic_elements
							) {
								break;
							}
	
							$expects_closer = ! (
								'html' === $namespace
									? ( WP_HTML_Processor::is_void( $token_name ) || $is_special_atomic_element )
									: $has_self_closing_flag
							);
	
							$self_closer = ( 'html' !== $namespace && $has_self_closing_flag ) ? ' /' : '';
							$closing_tag = $is_special_atomic_element ? "</{$tag_name}>" : '';
	
							$attribute_names    = $this->get_attribute_names_with_prefix( '' );
							$element_attributes = $this->allowed_html[ $tag_name ];
	
							// Check for required attributes.
							$required_attributes = array();
							if ( is_array( $element_attributes ) ) {
								foreach ( $element_attributes as $name => $spec ) {
									if ( true === ( $spec['required'] ?? false ) ) {
										$required_attributes[ $name ] = true;
									}
								}
							}
	
							/*
							 * Allow `data-*` attributes.
							 *
							 * When specifying `$allowed_html`, the attribute name should be set as
							 * `data-*` (not to be mixed with the HTML 4.0 `data` attribute, see
							 * https://www.w3.org/TR/html40/struct/objects.html#adef-data).
							 *
							 * Note: the attribute name should only contain `A-Za-z0-9_-` chars.
							 */
							if ( ! empty( $element_attributes['data-*'] ) ) {
								if ( is_array( $attribute_names ) ) {
									foreach ( $attribute_names as $name ) {
										if (
											1 === preg_match( '/^data-[a-z0-9_-]+$/', $name ) &&
											(
												! isset( $element_attributes[ $name ] ) ||
												'' === $element_attributes[ $name ]
											)
										) {
											$element_attributes[ $name ] = $element_attributes['data-*'];
										}
									}
								}
	
								unset( $element_attributes['data-*'] );
							}
	
							$tag_maker = new self(
								"<{$tag_name}{$self_closer}>{$closing_tag}",
								$this->specified_allowed_html,
								$this->allowed_html,
								$this->allowed_protocols,
								$this->uri_attributes
							);
							$tag_maker->change_parsing_namespace( $namespace );
							$tag_maker->next_token();
							if ( is_array( $attribute_names ) ) {
								foreach ( $attribute_names as $name ) {
									$spec = $element_attributes[ $name ] ?? null;
	
									// This attribute is not specified, thus not allowed. Skip it.
									if ( null === $spec || '' === $spec ) {
										continue;
									}
	
									/*
									 * An Interactivity API binding replaces an attribute value when the content
									 * is rendered, after KSES has checked it. Where KSES restricts attribute values
									 * on an element, only bindings of attributes it allows there with any value
									 * are kept.
									 */
									if (
										str_starts_with( $name, 'data-wp-bind--' ) &&
										_wp_kses_directive_binds_value_restricted_attribute( $name, $this->allowed_html[ $tag_name ] )
									) {
										continue;
									}
	
									$raw_value   = $this->get_attribute( $name );
									$value       = is_string( $raw_value ) ? $raw_value : '';
									$given_value = $value;
	
									// Process the style attribute through CSS sanitization.
									if ( 'style' === $name ) {
										if ( ! is_string( $raw_value ) ) {
											continue;
										}
	
										$value = safecss_filter_attr( $value );
										if ( '' === trim( $value ) ) {
											continue;
										}
									}
	
									$is_url_ish = in_array( strtolower( $name ), $this->uri_attributes, true );
									if ( $is_url_ish ) {
										$value = wp_kses_bad_protocol( $value, $this->allowed_protocols );
									}
	
									/*
									 * Process the remaining attributes according to their policies.
									 *
									 * Non-array values for the attribute specification are assumed
									 * to be `true`, thus permitting the attribute.
									 */
									if ( is_array( $spec ) ) {
										foreach ( $spec as $property => $constraint ) {
											$vless = true === $raw_value ? 'y' : 'n';
	
											if ( ! wp_kses_check_attr_val( $value, $vless, $property, $constraint ) ) {
												continue 2;
											}
										}
									}
	
									// All updates are enqueued as boolean placeholders.
									if ( ! $tag_maker->set_attribute( $name, true ) ) {
										continue;
									}
	
									$should_remain_true = true === $raw_value && '' === $value;
	
									if ( ! $should_remain_true ) {
										$lower_name = strtolower( $name );
										$escaped    = null;
	
										/*
										 * If the value did not change through sanitization, then preserve
										 * as much of the original escaping as possible.
										 *
										 * Fetch the original value by modifying it from the input string,
										 * reading the span, and then erasing the update.
										 */
										if (
											is_string( $raw_value ) &&
											$given_value === $value &&
											$this->set_attribute( $lower_name, true )
										) {
											$original     = $this->lexical_updates[ $lower_name ];
											$original_at  = $original->start;
											$original_end = $original->start + $original->length;
											unset( $this->lexical_updates[ $lower_name ] );
	
											// Assignment follows the first `=` not at the beginning of the attribute name.
											$equals_at = $original_at + 1 + strcspn( $this->html, '=', $original_at + 1, $original->length - 1 );
											if ( $equals_at < $original_end && 1 === strspn( $this->html, '"\'', $original_end - 1, 1 ) ) {
												// This might be a quoted attribute; find the opening quote.
												$quoting_at = $equals_at + 1 + strspn( $this->html, " \t\f\r\n", $equals_at + 1, $original_end - $equals_at - 1 );
												if ( $this->html[ $original_end - 1 ] === $this->html[ $quoting_at ] ) {
													$escaped = self::normalize_text( 'attribute', $this->html, $quoting_at + 1, $original_end - $quoting_at - 2 );
													$escaped = str_replace( "\r\n", "\n", $escaped );
													$escaped = str_replace( "\r", "\n", $escaped );
													$escaped = str_replace( "\x00", "\u{FFFD}", $escaped );
												}
											}
										}
	
										if ( ! isset( $escaped ) ) {
											$escaped = strtr(
												$value,
												array(
													"\r" => '&#xD;',
													'"'  => '&quot;',
													"'"  => '&apos;',
													'<'  => '&lt;',
													'&'  => '&amp;',
													'>'  => '&gt;',
													'['  => '&#x5B;',
													']'  => '&#x5D;',
												)
											);
										}
	
										$tag_maker->lexical_updates[ $lower_name ]->text = " {$lower_name}=\"{$escaped}\"";
									}
	
									unset( $required_attributes[ $name ] );
								}
							}
	
							$needs_special_newline = 'html' === $namespace && ( 'PRE' === $token_name || 'LISTING' === $token_name );
	
							if ( ! empty( $required_attributes ) ) {
								if ( ! $expects_closer ) {
									break;
								}
	
								/*
								 * Since this processor cannot track nesting of HTML elements
								 * generally, leave opening tags when required attributes are
								 * missing, but strip them of their attributes.
								 */
								$output .= "<{$tag_name}>";
								$this->note_written_start_tag( $token_name, $namespace );
								if ( $needs_special_newline ) {
									$special_newline_at = strlen( $output );
								}
								break;
							}
	
							if ( $is_special_atomic_element ) {
								switch ( $token_name ) {
									case 'IFRAME':
										/*
										 * IFRAME contents are ignored, so there is no reason to allow
										 * them from untrusted inputs.
										 */
										$tag_maker->set_modifiable_text( '' );
										break;
	
									case 'TEXTAREA':
									case 'TITLE':
										// Extract the raw text span via temporarily modifying the modifiable text.
										$this->set_modifiable_text( '' );
										$raw_text_bounds = $this->lexical_updates['modifiable text'];
										unset( $this->lexical_updates['modifiable text'] );
	
										$normalized_text = self::normalize_text( 'data', $this->html, $raw_text_bounds->start, $raw_text_bounds->length );
										$normalized_text = strtr(
											$normalized_text,
											array(
												"\x00" => "\u{FFFD}",
												"\r"   => '&#xD;',
											)
										);
	
										/*
										 * RCDATA nodes can be safely escaped, but this must be
										 * done after enqueuing the update to avoid double-escaping.
										 */
										$tag_maker->set_modifiable_text( '' );
										$tag_maker->lexical_updates['modifiable text']->text = $normalized_text;
										break;
	
									case 'NOEMBED':
									case 'NOFRAMES':
									case 'XMP':
										/*
										 * These elements are obsolete and their contents are not
										 * unescaped; therefore make a visual change to prevent
										 * downstream parsers from interpreting content as markup.
										 * The alternative is rejecting the elements entirely, which
										 * is the default behavior unless they are specifically allowed.
										 *
										 * Replacing angle brackets with U+27E8 and U+27E9 is a practical
										 * content degradation that will mostly preserve the contents
										 * perceptually while retaining as much as is safely possible.
										 */
										$text = strtr(
											$text,
											array(
												'<' => '⟨',
												'>' => '⟩',
											)
										);
										$tag_maker->set_modifiable_text( $text );
										break;
	
									default:
										if ( self::contains_a_block_delimiter( $text ) ) {
											/*
											 * Reject special atomic elements whose contents contain the syntax
											 * for a block comment delimiter to prevent accidental parses. There
											 * is no reliable way to escape their content, so rejecting it is a
											 * more fitting approach for untrusted inputs.
											 */
											$tag_maker->set_modifiable_text( '' );
										} else {
											// Otherwise consider the contents safe to pass through.
											$tag_maker->set_modifiable_text( $text );
										}
								}
							}
	
							$output .= $tag_maker->get_updated_html();
							$this->note_written_start_tag( $token_name, $namespace );
							if ( $needs_special_newline ) {
								$special_newline_at = strlen( $output );
							}
	
							break;
					}
	
					// Re-enter the HTML namespace.
					if ( 'html' !== $namespace ) {
						if ( $has_self_closing_flag ) {
							array_pop( $this->foreign_content_stack );
	
							if ( 'math' === $namespace && 'ANNOTATION-XML' === $token_name ) {
								--$this->math_annotation_xml_depth;
							}
						}
	
						if ( empty( $this->foreign_content_stack ) ) {
							$is_in_mathml_text_integration_point = false;
							$is_in_svg_html_integration_point    = false;
							$this->change_parsing_namespace( 'html' );
							$foreign_content_starts_at = PHP_INT_MAX;
							$foreign_closed_blocks     = array();
						} elseif ( '#tag' === $token_type && ! $has_self_closing_flag ) {
							switch ( $token_name ) {
								case 'MI':
								case 'MN':
								case 'MO':
								case 'MS':
								case 'MTEXT':
									$is_in_mathml_text_integration_point = ! $is_closer && 'math' === $namespace;
									break;
	
								case 'DESC':
								case 'FOREIGNOBJECT':
								case 'TITLE':
									$is_in_svg_html_integration_point = ! $is_closer && 'svg' === $namespace;
									break;
							}
						}
					}
	
					if ( 'TEMPLATE' === $token_name && $template_depth > 0 && $is_closer && 'html' === $namespace ) {
						--$template_depth;
						array_pop( $this->template_column_groups );
					}
				}
	
				/*
				 * While there might have been an incomplete token in the output stream,
				 * there is no need to render it to the output. They would disappear on
				 * their own in a browser if they ended the document, but here they do
				 * not end the document; instead, they are likely being inserted into an
				 * existing document, where the incomplete token might mess with the rest
				 * of the page’s HTML structure.
				 */
	
				$sanitized = substr( $output, 0, $foreign_content_starts_at );
	
				// Templates should be contained within blocks, so close them first.
				if ( $template_depth > 0 && isset( $this->allowed_html['template'] ) ) {
					$sanitized .= str_repeat( '</template>', $template_depth );
				}
	
				// Close any remaining-open blocks ensure isolation of block content.
				foreach ( $foreign_closed_blocks as $block_name ) {
					$sanitized .= "<!-- /wp:{$block_name} -->";
				}
	
				for ( $i = count( $open_blocks ) - 1; $i >= 0; $i-- ) {
					// Skip blocks that were opened when inside truncated foreign content.
					if ( $open_blocks_at[ $i ] >= $foreign_content_starts_at ) {
						continue;
					}
	
					$block_name = $open_blocks[ $i ];
					$sanitized .= "<!-- /wp:{$block_name} -->";
				}
	
				return $sanitized;
			}
		};
	
		return $processor->sanitize();
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( '_wp_kses_restricts_attribute_values' ) ) :
	function _wp_kses_restricts_attribute_values( $allowed_attributes ): bool {
		if ( ! is_array( $allowed_attributes ) ) {
			return false;
		}
	
		foreach ( $allowed_attributes as $attribute_rules ) {
			if ( ! is_array( $attribute_rules ) ) {
				continue;
			}
			foreach ( array_keys( $attribute_rules ) as $rule ) {
				if ( ! in_array( strtolower( (string) $rule ), array( 'required', 'valueless' ), true ) ) {
					return true;
				}
			}
		}
	
		return false;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( '_wp_kses_directive_binds_value_restricted_attribute' ) ) :
	function _wp_kses_directive_binds_value_restricted_attribute( string $directive_name, $allowed_attributes ): bool {
		if ( ! str_starts_with( $directive_name, 'data-wp-bind--' ) ) {
			return false;
		}
	
		if ( ! _wp_kses_restricts_attribute_values( $allowed_attributes ) ) {
			return false;
		}
	
		/*
		 * Both the whole remainder of the name and the part before a unique ID are checked, so
		 * that the result does not depend on how the unique ID is parsed. A binding with a unique
		 * ID is not applied at all, so removing one changes nothing.
		 */
		$bound_attribute  = substr( $directive_name, strlen( 'data-wp-bind--' ) );
		$bound_attributes = array( $bound_attribute );
		$unique_id_index  = strpos( $bound_attribute, '---' );
		if ( false !== $unique_id_index ) {
			$bound_attributes[] = substr( $bound_attribute, 0, $unique_id_index );
		}
	
		foreach ( $bound_attributes as $attribute_name ) {
			if ( isset( $allowed_attributes[ $attribute_name ] ) ) {
				$rules = $allowed_attributes[ $attribute_name ];
			} elseif ( 1 === preg_match( '/^data-[a-z0-9_-]+$/', $attribute_name ) && isset( $allowed_attributes['data-*'] ) ) {
				$rules = $allowed_attributes['data-*'];
			} else {
				return true;
			}
	
			if ( ! $rules || is_array( $rules ) ) {
				return true;
			}
		}
	
		return false;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_xml_named_entities' ) ) :
	function wp_kses_xml_named_entities( $matches ) {
		global $allowedentitynames, $allowedxmlentitynames;
	
		if ( empty( $matches[1] ) ) {
			return '';
		}
	
		$i = $matches[1];
	
		if ( in_array( $i, $allowedxmlentitynames, true ) ) {
			return "&$i;";
		} elseif ( in_array( $i, $allowedentitynames, true ) ) {
			return html_entity_decode( "&$i;", ENT_HTML5 );
		}
	
		return "&amp;$i;";
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_uri_attributes' ) ) :
	function wp_kses_uri_attributes() {
		$uri_attributes = array(
			'action',
			'archive',
			'background',
			'cite',
			'classid',
			'codebase',
			'data',
			'formaction',
			'href',
			'icon',
			'longdesc',
			'manifest',
			'poster',
			'profile',
			'src',
			'usemap',
			'xmlns',
		);
	
		/**
		 * Filters the list of attributes that are required to contain a URL.
		 *
		 * Use this filter to add any `data-` attributes that are required to be
		 * validated as a URL.
		 *
		 * @since 5.0.1
		 *
		 * @param string[] $uri_attributes HTML attribute names whose value contains a URL.
		 */
		$uri_attributes = apply_filters( 'wp_kses_uri_attributes', $uri_attributes );
	
		return $uri_attributes;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_post_deep' ) ) :
	function wp_kses_post_deep( $data ) {
		return map_deep( $data, 'wp_kses_post' );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_one_attr' ) ) :
	function wp_kses_one_attr( $attr, $element ) {
		$uris              = wp_kses_uri_attributes();
		$allowed_html      = wp_kses_allowed_html( 'post' );
		$allowed_protocols = wp_allowed_protocols();
		$attr              = wp_kses_no_null( $attr, array( 'slash_zero' => 'keep' ) );
	
		// Preserve leading and trailing whitespace.
		$matches = array();
		preg_match( '/^\s*/', $attr, $matches );
		$lead = $matches[0];
		preg_match( '/\s*$/', $attr, $matches );
		$trail = $matches[0];
		if ( empty( $trail ) ) {
			$attr = substr( $attr, strlen( $lead ) );
		} else {
			$attr = substr( $attr, strlen( $lead ), -strlen( $trail ) );
		}
	
		// Parse attribute name and value from input.
		$split = preg_split( '/\s*=\s*/', $attr, 2 );
		$name  = $split[0];
		if ( count( $split ) === 2 ) {
			$value = $split[1];
	
			/*
			 * Remove quotes surrounding $value.
			 * Also guarantee correct quoting in $attr for this one attribute.
			 */
			if ( '' === $value ) {
				$quote = '';
			} else {
				$quote = $value[0];
			}
			if ( '"' === $quote || "'" === $quote ) {
				if ( ! str_ends_with( $value, $quote ) ) {
					return '';
				}
				$value = substr( $value, 1, -1 );
			} else {
				$quote = '"';
			}
	
			// Sanitize quotes, angle braces, and entities.
			$value = esc_attr( $value );
	
			// Sanitize URI values.
			if ( in_array( strtolower( $name ), $uris, true ) ) {
				$value = wp_kses_bad_protocol( $value, $allowed_protocols );
			}
	
			$attr  = "$name=$quote$value$quote";
			$vless = 'n';
		} else {
			$value = '';
			$vless = 'y';
		}
	
		// Sanitize attribute by name.
		wp_kses_attr_check( $name, $value, $attr, $vless, $element, $allowed_html );
	
		// Restore whitespace.
		return $lead . $attr . $trail;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_attr_check' ) ) :
	function wp_kses_attr_check( &$name, &$value, &$whole, $vless, $element, $allowed_html ) {
		$name_low    = strtolower( $name );
		$element_low = strtolower( $element );
	
		if ( ! isset( $allowed_html[ $element_low ] ) ) {
			$name  = '';
			$value = '';
			$whole = '';
			return false;
		}
	
		$allowed_attr = $allowed_html[ $element_low ];
	
		if ( ! isset( $allowed_attr[ $name_low ] ) || '' === $allowed_attr[ $name_low ] ) {
			/*
			 * Allow `data-*` attributes.
			 *
			 * When specifying `$allowed_html`, the attribute name should be set as
			 * `data-*` (not to be mixed with the HTML 4.0 `data` attribute, see
			 * https://www.w3.org/TR/html40/struct/objects.html#adef-data).
			 *
			 * Note: the attribute name should only contain `A-Za-z0-9_-` chars.
			 */
			if ( str_starts_with( $name_low, 'data-' ) && ! empty( $allowed_attr['data-*'] )
				&& preg_match( '/^data-[a-z0-9_-]+$/', $name_low, $match )
			) {
				/*
				 * Add the whole attribute name to the allowed attributes and set any restrictions
				 * for the `data-*` attribute values for the current element.
				 */
				$allowed_attr[ $match[0] ] = $allowed_attr['data-*'];
			} else {
				$name  = '';
				$value = '';
				$whole = '';
				return false;
			}
		}
	
		/*
		 * An Interactivity API binding replaces an attribute value when the content is rendered,
		 * after KSES has checked it. Where KSES restricts attribute values on an element, only
		 * bindings of attributes it allows there with any value are kept.
		 */
		if (
			str_starts_with( $name_low, 'data-wp-bind--' ) &&
			_wp_kses_directive_binds_value_restricted_attribute( $name_low, $allowed_attr )
		) {
			$name  = '';
			$value = '';
			$whole = '';
			return false;
		}
	
		if ( 'style' === $name_low ) {
			$decoded_value = WP_HTML_Decoder::decode_attribute( $value );
			$new_value     = safecss_filter_attr( $decoded_value );
	
			if ( empty( $new_value ) ) {
				$name  = '';
				$value = '';
				$whole = '';
				return false;
			}
	
			if ( $new_value !== $decoded_value ) {
				$encoded_value = esc_attr( $new_value );
				$whole         = str_replace( $value, $encoded_value, $whole );
				$value         = $encoded_value;
			}
		}
	
		if ( is_array( $allowed_attr[ $name_low ] ) ) {
			// There are some checks.
			foreach ( $allowed_attr[ $name_low ] as $currkey => $currval ) {
				if ( ! wp_kses_check_attr_val( $value, $vless, $currkey, $currval ) ) {
					$name  = '';
					$value = '';
					$whole = '';
					return false;
				}
			}
		}
	
		return true;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_attr_parse' ) ) :
	function wp_kses_attr_parse( $element ) {
		$valid = preg_match( '%^(<\s*)(/\s*)?([a-zA-Z0-9]+\s*)([^>]*)(>?)$%', $element, $matches );
		if ( 1 !== $valid ) {
			return false;
		}
	
		$begin  = $matches[1];
		$slash  = $matches[2];
		$elname = $matches[3];
		$attr   = $matches[4];
		$end    = $matches[5];
	
		if ( '' !== $slash ) {
			// Closing elements do not get parsed.
			return false;
		}
	
		// Is there a closing XHTML slash at the end of the attributes?
		if ( 1 === preg_match( '%\s*/\s*$%', $attr, $matches ) ) {
			$xhtml_slash = $matches[0];
			$attr        = substr( $attr, 0, -strlen( $xhtml_slash ) );
		} else {
			$xhtml_slash = '';
		}
	
		// Split it.
		$attrarr = wp_kses_hair_parse( $attr );
		if ( false === $attrarr ) {
			return false;
		}
	
		// Make sure all input is returned by adding front and back matter.
		array_unshift( $attrarr, $begin . $slash . $elname );
		array_push( $attrarr, $xhtml_slash . $end );
	
		return $attrarr;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_hair_parse' ) ) :
	function wp_kses_hair_parse( $attr ) {
		if ( '' === $attr ) {
			return array();
		}
	
		$regex =
			'(?:
					[_a-zA-Z][-_a-zA-Z0-9:.]* # Attribute name.
				|
					\[\[?[^\[\]]+\]\]?        # Shortcode in the name position implies unfiltered_html.
			)
			(?:                               # Attribute value.
				\s*=\s*                       # All values begin with "=".
				(?:
					"[^"]*"                   # Double-quoted.
				|
					\'[^\']*\'                # Single-quoted.
				|
					[^\s"\']+                 # Non-quoted.
					(?:\s|$)                  # Must have a space.
				)
			|
				(?:\s|$)                      # If attribute has no value, space is required.
			)
			\s*                               # Trailing space is optional except as mentioned above.
			';
	
		/*
		 * Although it is possible to reduce this procedure to a single regexp,
		 * we must run that regexp twice to get exactly the expected result.
		 *
		 * Note: do NOT remove the `x` modifiers as they are essential for the above regex!
		 */
	
		$validation = "/^($regex)+$/x";
		$extraction = "/$regex/x";
	
		if ( 1 === preg_match( $validation, $attr ) ) {
			preg_match_all( $extraction, $attr, $attrarr );
			return $attrarr[0];
		} else {
			return false;
		}
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_allowed_html' ) ) :
	function wp_kses_allowed_html( $context = '' ) {
		global $allowedposttags, $allowedtags, $allowedentitynames;
	
		if ( is_array( $context ) ) {
			// When `$context` is an array it's actually an array of allowed HTML elements and attributes.
			$html    = $context;
			$context = 'explicit';
	
			/**
			 * Filters the HTML tags that are allowed for a given context.
			 *
			 * HTML tags and attribute names are case-insensitive in HTML but must be
			 * added to the KSES allow list in lowercase. An item added to the allow list
			 * in upper or mixed case will not recognized as permitted by KSES.
			 *
			 * @since 3.5.0
			 *
			 * @param array[] $html    Allowed HTML tags.
			 * @param string  $context Context name.
			 */
			return apply_filters( 'wp_kses_allowed_html', $html, $context );
		}
	
		switch ( $context ) {
			case 'post':
				/** This filter is documented in wp-includes/kses.php */
				$tags = apply_filters( 'wp_kses_allowed_html', $allowedposttags, $context );
	
				// 5.0.1 removed the `<form>` tag, allow it if a filter is allowing it's sub-elements `<input>` or `<select>`.
				if ( ! CUSTOM_TAGS && ! isset( $tags['form'] ) && ( isset( $tags['input'] ) || isset( $tags['select'] ) ) ) {
					$tags = $allowedposttags;
	
					$tags['form'] = array(
						'action'         => true,
						'accept'         => true,
						'accept-charset' => true,
						'enctype'        => true,
						'method'         => true,
						'name'           => true,
						'target'         => true,
					);
	
					/** This filter is documented in wp-includes/kses.php */
					$tags = apply_filters( 'wp_kses_allowed_html', $tags, $context );
				}
	
				return $tags;
	
			case 'user_description':
			case 'pre_term_description':
			case 'pre_user_description':
				$tags                = $allowedtags;
				$tags['a']['rel']    = true;
				$tags['a']['target'] = true;
				/** This filter is documented in wp-includes/kses.php */
				return apply_filters( 'wp_kses_allowed_html', $tags, $context );
	
			case 'strip':
				/** This filter is documented in wp-includes/kses.php */
				return apply_filters( 'wp_kses_allowed_html', array(), $context );
	
			case 'entities':
				/** This filter is documented in wp-includes/kses.php */
				return apply_filters( 'wp_kses_allowed_html', $allowedentitynames, $context );
	
			case 'data':
			default:
				/** This filter is documented in wp-includes/kses.php */
				return apply_filters( 'wp_kses_allowed_html', $allowedtags, $context );
		}
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( '_wp_add_global_attributes' ) ) :
	function _wp_add_global_attributes( $value ) {
		$global_attributes = array(
			'aria-controls'    => true,
			'aria-current'     => true,
			'aria-describedby' => true,
			'aria-details'     => true,
			'aria-expanded'    => true,
			'aria-hidden'      => true,
			'aria-label'       => true,
			'aria-labelledby'  => true,
			'aria-live'        => true,
			'class'            => true,
			'data-*'           => true,
			'dir'              => true,
			'hidden'           => true,
			'id'               => true,
			'lang'             => true,
			'style'            => true,
			'tabindex'         => true,
			'title'            => true,
			'role'             => true,
			'xml:lang'         => true,
		);
	
		if ( true === $value ) {
			$value = array();
		}
	
		if ( is_array( $value ) ) {
			return array_merge( $value, $global_attributes );
		}
	
		return $value;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( '_wp_kses_split_callback' ) ) :
	function _wp_kses_split_callback( $matches ) {
		global $pass_allowed_html, $pass_allowed_protocols;
	
		return wp_kses_split2( $matches[0], $pass_allowed_html, $pass_allowed_protocols );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_named_entities' ) ) :
	function wp_kses_named_entities( $matches ) {
		global $allowedentitynames;
	
		if ( empty( $matches[1] ) ) {
			return '';
		}
	
		$i = $matches[1];
		return ( ! in_array( $i, $allowedentitynames, true ) ) ? "&amp;$i;" : "&$i;";
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( '_wp_kses_decode_entities_chr' ) ) :
	function _wp_kses_decode_entities_chr( $matches ) {
		return chr( $matches[1] );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( '_wp_kses_decode_entities_chr_hexdec' ) ) :
	function _wp_kses_decode_entities_chr_hexdec( $matches ) {
		return chr( hexdec( $matches[1] ) );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_data' ) ) :
	function wp_kses_data( $data ) {
		return wp_kses( $data, current_filter() );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_post' ) ) :
	function wp_kses_post( $data ) {
		return wp_kses( $data, 'post' );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'safecss_filter_attr' ) ) :
	function safecss_filter_attr( $css, $deprecated = '' ) {
		if ( ! empty( $deprecated ) ) {
			_deprecated_argument( __FUNCTION__, '2.8.1' ); // Never implemented.
		}
	
		$css = wp_kses_no_null( $css );
		$css = str_replace( array( "\n", "\r", "\t" ), '', $css );
	
		$allowed_protocols = wp_allowed_protocols();
	
		/** @todo Parse enough CSS to split rules without breaking on things like quoted strings. */
		$css_array = explode( ';', trim( $css ) );
	
		/**
		 * Filters the list of allowed CSS attributes.
		 *
		 * @since 2.8.1
		 * @since 7.1.0 Added support for SVG presentation attributes.
		 * @since 7.2.0 Added support for `background-clip` and its vendor prefixed companions.
		 *
		 * @param string[] $attr Array of allowed CSS attributes.
		 */
		$allowed_attr = apply_filters(
			'safe_style_css',
			array(
				'background',
				'background-color',
				'background-image',
				'background-position',
				'background-repeat',
				'background-size',
				'background-attachment',
				'background-blend-mode',
				'background-clip',
				'-webkit-background-clip',
				'-webkit-text-fill-color',
	
				'border',
				'border-radius',
				'border-width',
				'border-color',
				'border-style',
				'border-right',
				'border-right-color',
				'border-right-style',
				'border-right-width',
				'border-bottom',
				'border-bottom-color',
				'border-bottom-left-radius',
				'border-bottom-right-radius',
				'border-bottom-style',
				'border-bottom-width',
				'border-bottom-right-radius',
				'border-bottom-left-radius',
				'border-left',
				'border-left-color',
				'border-left-style',
				'border-left-width',
				'border-top',
				'border-top-color',
				'border-top-left-radius',
				'border-top-right-radius',
				'border-top-style',
				'border-top-width',
				'border-top-left-radius',
				'border-top-right-radius',
	
				'border-spacing',
				'border-collapse',
				'caption-side',
	
				'columns',
				'column-count',
				'column-fill',
				'column-gap',
				'column-rule',
				'column-span',
				'column-width',
	
				'display',
	
				'color',
				'filter',
				'font',
				'font-family',
				'font-size',
				'font-style',
				'font-variant',
				'font-weight',
				'letter-spacing',
				'line-height',
				'text-align',
				'text-decoration',
				'text-indent',
				'text-shadow',
				'text-transform',
				'white-space',
	
				'height',
				'min-height',
				'max-height',
	
				'width',
				'min-width',
				'max-width',
	
				'margin',
				'margin-right',
				'margin-bottom',
				'margin-left',
				'margin-top',
				'margin-block-start',
				'margin-block-end',
				'margin-inline-start',
				'margin-inline-end',
	
				'padding',
				'padding-right',
				'padding-bottom',
				'padding-left',
				'padding-top',
				'padding-block-start',
				'padding-block-end',
				'padding-inline-start',
				'padding-inline-end',
	
				'flex',
				'flex-basis',
				'flex-direction',
				'flex-flow',
				'flex-grow',
				'flex-shrink',
				'flex-wrap',
	
				'gap',
				'column-gap',
				'row-gap',
	
				'grid-template-columns',
				'grid-auto-columns',
				'grid-column-start',
				'grid-column-end',
				'grid-column',
				'grid-column-gap',
				'grid-template-rows',
				'grid-auto-rows',
				'grid-row-start',
				'grid-row-end',
				'grid-row',
				'grid-row-gap',
				'grid-gap',
	
				'justify-content',
				'justify-items',
				'justify-self',
				'align-content',
				'align-items',
				'align-self',
	
				'clear',
				'cursor',
				'direction',
				'float',
				'list-style-type',
				'object-fit',
				'object-position',
				'opacity',
				'overflow',
				'vertical-align',
				'writing-mode',
	
				'position',
				'top',
				'right',
				'bottom',
				'left',
				'z-index',
				'box-shadow',
				'aspect-ratio',
				'container-type',
	
				'fill',
				'fill-opacity',
				'fill-rule',
	
				'stroke',
				'stroke-dasharray',
				'stroke-dashoffset',
				'stroke-linecap',
				'stroke-linejoin',
				'stroke-miterlimit',
				'stroke-opacity',
				'stroke-width',
	
				'color-interpolation',
				'color-interpolation-filters',
				'paint-order',
				'stop-color',
				'stop-opacity',
				'flood-color',
				'flood-opacity',
				'lighting-color',
	
				'marker',
				'marker-end',
				'marker-mid',
				'marker-start',
	
				'clip-path',
				'clip-rule',
				'mask',
				'mask-type',
	
				'cx',
				'cy',
				'r',
				'rx',
				'ry',
				'x',
				'y',
				'd',
	
				'alignment-baseline',
				'baseline-shift',
				'dominant-baseline',
				'glyph-orientation-horizontal',
				'glyph-orientation-vertical',
				'text-anchor',
				'unicode-bidi',
				'word-spacing',
	
				'font-size-adjust',
				'font-stretch',
	
				'color-rendering',
				'image-rendering',
				'shape-rendering',
				'text-rendering',
				'vector-effect',
	
				'transform',
				'transform-origin',
	
				'pointer-events',
				'visibility',
	
				'anchor-name',
				'anchor-scope',
				'position-anchor',
				'position-area',
				'position-try',
				'position-try-fallbacks',
				'position-try-order',
				'position-visibility',
	
				// Custom CSS properties.
				'--*',
			)
		);
	
		/*
		 * CSS attributes that accept URL data types.
		 *
		 * This is in accordance to the CSS spec and unrelated to
		 * the sub-set of supported attributes above.
		 *
		 * See: https://developer.mozilla.org/en-US/docs/Web/CSS/url
		 */
		$css_url_data_types = array(
			'background',
			'background-image',
	
			'cursor',
			'filter',
	
			'list-style',
			'list-style-image',
	
			// SVG presentation properties that accept url() references.
			'clip-path',
			'fill',
			'marker',
			'marker-end',
			'marker-mid',
			'marker-start',
			'mask',
			'stroke',
		);
	
		/*
		 * CSS attributes that accept gradient data types.
		 *
		 */
		$css_gradient_data_types = array(
			'background',
			'background-image',
		);
	
		if ( empty( $allowed_attr ) ) {
			return $css;
		}
	
		$css = '';
		foreach ( $css_array as $css_item ) {
			if ( '' === $css_item ) {
				continue;
			}
	
			$css_item        = trim( $css_item );
			$css_test_string = $css_item;
			$found           = false;
			$url_attr        = false;
			$gradient_attr   = false;
			$is_custom_var   = false;
	
			if ( ! str_contains( $css_item, ':' ) ) {
				$found = true;
			} else {
				$parts        = explode( ':', $css_item, 2 );
				$css_selector = trim( $parts[0] );
	
				// Allow assigning values to CSS variables.
				if ( in_array( '--*', $allowed_attr, true ) && preg_match( '/^--[a-zA-Z0-9-_]+$/', $css_selector ) ) {
					$allowed_attr[] = $css_selector;
					$is_custom_var  = true;
				}
	
				if ( in_array( $css_selector, $allowed_attr, true ) ) {
					$found         = true;
					$url_attr      = in_array( $css_selector, $css_url_data_types, true );
					$gradient_attr = in_array( $css_selector, $css_gradient_data_types, true );
				}
	
				if ( $is_custom_var ) {
					$css_value     = trim( $parts[1] );
					$url_attr      = str_starts_with( $css_value, 'url(' );
					$gradient_attr = str_contains( $css_value, '-gradient(' );
				}
			}
	
			if ( $found && $url_attr ) {
				// Simplified: matches the sequence `url(*)`.
				preg_match_all( '/url\([^)]+\)/', $parts[1], $url_matches );
	
				foreach ( $url_matches[0] as $url_match ) {
					// Clean up the URL from each of the matches above.
					preg_match( '/^url\(\s*([\'\"]?)(.*)(\g1)\s*\)$/', $url_match, $url_pieces );
	
					if ( empty( $url_pieces[2] ) ) {
						$found = false;
						break;
					}
	
					$url = trim( $url_pieces[2] );
	
					if ( empty( $url ) || wp_kses_bad_protocol( $url, $allowed_protocols ) !== $url ) {
						$found = false;
						break;
					} else {
						// Remove the whole `url(*)` bit that was matched above from the CSS.
						$css_test_string = str_replace( $url_match, '', $css_test_string );
					}
				}
			}
	
			if ( $found && $gradient_attr ) {
				/*
				 * Match every `*-gradient()` in the value, allowing one level of nested functions
				 * (e.g. rgb(), hsl(), var()). Matching each occurrence, rather than requiring the
				 * whole value to be a single gradient, lets a gradient combine with a url() image.
				 */
				preg_match_all( '/(?:repeating-)?(?:linear|radial|conic)-gradient\((?:[^()]|\([^()]*\))*\)/', $css_test_string, $gradient_matches );
	
				foreach ( $gradient_matches[0] as $gradient_match ) {
					// Remove each `gradient()` bit that was matched above from the CSS.
					$css_test_string = str_replace( $gradient_match, '', $css_test_string );
				}
			}
	
			if ( $found ) {
				/*
				 * Allow CSS functions like var(), calc(), etc. by removing them from the test string.
				 * Nested functions and parentheses are also removed, so long as the parentheses are balanced.
				 */
				$css_test_string = preg_replace(
					'/\b(?:'
						// General purpose value functions.
						. 'var|calc|min|max|minmax|clamp|repeat'
						// Transform functions.
						. '|matrix|matrix3d|perspective'
						. '|rotate|rotate3d|rotateX|rotateY|rotateZ'
						. '|scale|scale3d|scaleX|scaleY|scaleZ'
						. '|skew|skewX|skewY'
						. '|translate|translate3d|translateX|translateY|translateZ'
						// Basic shape functions, as used by `clip-path`.
						. '|circle|ellipse|inset|path|polygon|rect|shape|xywh'
					. ')(\((?:[^()]|(?1))*\))/',
					'',
					$css_test_string
				);
	
				// Bail if the recursive function stripping hit a PCRE error (e.g. stack/backtrack limit).
				if ( null === $css_test_string ) {
					continue;
				}
	
				/*
				 * Disallow CSS containing \ ( & } = or comments, except for within url(), var(), calc(), etc.
				 * which were removed from the test string above.
				 */
				$allow_css = 0 === preg_match( '%[\\\(&=}]|/\*%', $css_test_string );
	
				/**
				 * Filters the check for unsafe CSS in `safecss_filter_attr`.
				 *
				 * Enables developers to determine whether a section of CSS should be allowed or discarded.
				 * By default, the value will be false if the part contains \ ( & } = or comments.
				 * Return true to allow the CSS part to be included in the output.
				 *
				 * @since 5.5.0
				 *
				 * @param bool   $allow_css       Whether the CSS in the test string is considered safe.
				 * @param string $css_test_string The CSS string to test.
				 */
				$allow_css = apply_filters( 'safecss_filter_attr_allow_css', $allow_css, $css_test_string );
	
				// Only add the CSS part if it passes the regex check.
				if ( $allow_css ) {
					if ( '' !== $css ) {
						$css .= ';';
					}
	
					$css .= $css_item;
				}
			}
		}
	
		return $css;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_normalize_entities3' ) ) :
	function wp_kses_normalize_entities3( $matches ) {
		if ( empty( $matches[1] ) ) {
			return '';
		}
	
		$hexchars = $matches[1];
	
		return ( ! valid_unicode( hexdec( $hexchars ) ) ) ? "&amp;#x$hexchars;" : '&#x' . ltrim( $hexchars, '0' ) . ';';
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'valid_unicode' ) ) :
	function valid_unicode( $i ) {
		$i = (int) $i;
	
		return (
			0x9 === $i || // U+0009 HORIZONTAL TABULATION (HT)
			0xA === $i || // U+000A LINE FEED (LF)
			0xD === $i || // U+000D CARRIAGE RETURN (CR)
			/*
			 * The valid Unicode characters according to the XML specification:
			 *
			 * > any Unicode character, excluding the surrogate blocks, FFFE, and FFFF.
			 */
			( 0x20 <= $i && $i <= 0xD7FF ) ||
			( 0xE000 <= $i && $i <= 0xFFFD ) ||
			( 0x10000 <= $i && $i <= 0x10FFFF )
		);
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_filter_nohtml_kses' ) ) :
	function wp_filter_nohtml_kses( $data ) {
		return addslashes( wp_kses( stripslashes( $data ), 'strip' ) );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_filter_post_kses' ) ) :
	function wp_filter_post_kses( $data ) {
		return addslashes( wp_kses( stripslashes( $data ), 'post' ) );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses' ) ) :
	function wp_kses( $content, $allowed_html, $allowed_protocols = array() ) {
		global $wp_kses_operating_mode;
	
		/**
		 * Filters whether to rely on the legacy parsing inside `wp_kses()`.
		 *
		 * @since 7.2.0
		 *
		 * @param bool $force_legacy_parser Whether to force using the legacy parser
		 *                                  instead of relying on the HTML API.
		 */
		if ( ! apply_filters( 'wp_kses_force_legacy_parser', true ) ) {
			return wp_sanitize_html_kses( (string) $content, $allowed_html, $allowed_protocols );
		}
	
		if ( empty( $allowed_protocols ) ) {
			$allowed_protocols = wp_allowed_protocols();
		}
	
		$content = wp_kses_no_null( $content, array( 'slash_zero' => 'keep' ) );
		$content = wp_kses_normalize_entities( $content );
	
		// Ensure that the legacy pre-kses filters run by setting the operating mode appropriately.
		try {
			$previous_kses_mode     = $wp_kses_operating_mode;
			$wp_kses_operating_mode = 'legacy';
			$content                = wp_kses_hook( $content, $allowed_html, $allowed_protocols );
		} finally {
			$wp_kses_operating_mode = $previous_kses_mode;
		}
	
		return wp_kses_split( $content, $allowed_html, $allowed_protocols );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_hook' ) ) :
	function wp_kses_hook( $content, $allowed_html, $allowed_protocols ) {
		/**
		 * Filters content to be run through KSES.
		 *
		 * @since 2.3.0
		 *
		 * @param string         $content           Content to filter through KSES.
		 * @param array[]|string $allowed_html      An array of allowed HTML elements and attributes,
		 *                                          or a context name such as 'post'. See wp_kses_allowed_html()
		 *                                          for the list of accepted context names.
		 * @param string[]       $allowed_protocols Array of allowed URL protocols.
		 */
		return apply_filters( 'pre_kses', $content, $allowed_html, $allowed_protocols );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_version' ) ) :
	function wp_kses_version() {
		return '0.2.2';
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_split' ) ) :
	function wp_kses_split( $content, $allowed_html, $allowed_protocols ) {
		global $pass_allowed_html, $pass_allowed_protocols;
	
		$pass_allowed_html      = $allowed_html;
		$pass_allowed_protocols = $allowed_protocols;
	
		$token_pattern = <<<REGEX
	~
		(                      # Detect comments of various flavors before attempting to find tags.
			(<!--.*?(-->|$))   #  - Normative HTML comments.
			|
			</[^a-zA-Z][^>]*>  #  - Closing tags with invalid tag names.
			|
			<![^>]*>           #  - Invalid markup declaration nodes. Not all invalid nodes
			                   #    are matched so as to avoid breaking legacy behaviors.
		)
		|
		(<[^>]*(>|$)|>)        # Tag-like spans of text.
	~x
	REGEX;
		return preg_replace_callback( $token_pattern, '_wp_kses_split_callback', $content );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_split2' ) ) :
	function wp_kses_split2( $content, $allowed_html, $allowed_protocols ) {
		$content = wp_kses_stripslashes( $content );
	
		/*
		 * The regex pattern used to split HTML into chunks attempts
		 * to split on HTML token boundaries. This function should
		 * thus receive chunks that _either_ start with meaningful
		 * syntax tokens, like a tag `<div>` or a comment `<!-- ... -->`.
		 *
		 * If the first character of the `$content` chunk _isn't_ one
		 * of these syntax elements, which always starts with `<`, then
		 * the match had to be for the final alternation of `>`. In such
		 * case, it's probably standing on its own and could be encoded
		 * with a character reference to remove ambiguity.
		 *
		 * In other words, if this chunk isn't from a match of a syntax
		 * token, it's just a plaintext greater-than (`>`) sign.
		 */
		if ( ! str_starts_with( $content, '<' ) ) {
			return '&gt;';
		}
	
		/*
		 * When certain invalid syntax constructs appear, the HTML parser
		 * shifts into what's called the "bogus comment state." This is a
		 * plaintext state that consumes everything until the nearest `>`
		 * and then transforms the entire span into an HTML comment.
		 *
		 * Preserve these comments and do not treat them like tags.
		 *
		 * @link https://html.spec.whatwg.org/#bogus-comment-state
		 */
		if ( 1 === preg_match( '~^(?:</[^a-zA-Z][^>]*>|<![a-z][^>]*>)$~', $content ) ) {
			/**
			 * Since the pattern matches `</…>` and also `<!…>`, this will
			 * preserve the type of the cleaned-up token in the output.
			 */
			$opener  = $content[1];
			$content = substr( $content, 2, -1 );
	
			do {
				$prev    = $content;
				$content = wp_kses( $content, $allowed_html, $allowed_protocols );
			} while ( $prev !== $content );
	
			// Recombine the modified inner content with the original token structure.
			return "<{$opener}{$content}>";
		}
	
		/*
		 * Normative HTML comments should be handled separately as their
		 * parsing rules differ from those for tags and text nodes.
		 */
		if ( str_starts_with( $content, '<!--' ) ) {
			$content = str_replace( array( '<!--', '-->' ), '', $content );
	
			while ( ( $newstring = wp_kses( $content, $allowed_html, $allowed_protocols ) ) !== $content ) {
				$content = $newstring;
			}
	
			if ( '' === $content ) {
				return '';
			}
	
			// Prevent multiple dashes in comments.
			$content = preg_replace( '/--+/', '-', $content );
			// Prevent three dashes closing a comment.
			$content = preg_replace( '/-$/', '', $content );
	
			return "<!--{$content}-->";
		}
	
		// It's seriously malformed.
		if ( ! preg_match( '%^<\s*(/\s*)?([a-zA-Z0-9-]+)([^>]*)>?$%', $content, $matches ) ) {
			return '';
		}
	
		$slash    = trim( $matches[1] );
		$elem     = $matches[2];
		$attrlist = $matches[3];
	
		if ( ! is_array( $allowed_html ) ) {
			$allowed_html = wp_kses_allowed_html( $allowed_html );
		}
	
		// They are using a not allowed HTML element.
		if ( ! isset( $allowed_html[ strtolower( $elem ) ] ) ) {
			return '';
		}
	
		// No attributes are allowed for closing elements.
		if ( '' !== $slash ) {
			return "</$elem>";
		}
	
		return wp_kses_attr( $elem, $attrlist, $allowed_html, $allowed_protocols );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_attr' ) ) :
	function wp_kses_attr( $element, $attr, $allowed_html, $allowed_protocols ) {
		if ( ! is_array( $allowed_html ) ) {
			$allowed_html = wp_kses_allowed_html( $allowed_html );
		}
	
		// Is there a closing XHTML slash at the end of the attributes?
		$xhtml_slash = '';
		if ( preg_match( '%\s*/\s*$%', $attr ) ) {
			$xhtml_slash = ' /';
		}
	
		// Are any attributes allowed at all for this element?
		$element_low = strtolower( $element );
		if ( empty( $allowed_html[ $element_low ] ) || true === $allowed_html[ $element_low ] ) {
			return "<$element$xhtml_slash>";
		}
	
		// Split it.
		$attrarr = wp_kses_hair( $attr, $allowed_protocols );
	
		// Check if there are attributes that are required.
		$required_attrs = array_filter(
			$allowed_html[ $element_low ],
			static function ( $required_attr_limits ) {
				return isset( $required_attr_limits['required'] ) && true === $required_attr_limits['required'];
			}
		);
	
		/*
		 * If a required attribute check fails, we can return nothing for a self-closing tag,
		 * but for a non-self-closing tag the best option is to return the element with attributes,
		 * as KSES doesn't handle matching the relevant closing tag.
		 */
		$stripped_tag = '';
		if ( empty( $xhtml_slash ) ) {
			$stripped_tag = "<$element>";
		}
	
		// Go through $attrarr, and save the allowed attributes for this element in $attr2.
		$attr2 = '';
		foreach ( $attrarr as $arreach ) {
			// Check if this attribute is required.
			$required = isset( $required_attrs[ strtolower( $arreach['name'] ) ] );
	
			if ( wp_kses_attr_check( $arreach['name'], $arreach['value'], $arreach['whole'], $arreach['vless'], $element, $allowed_html ) ) {
				$attr2 .= ' ' . $arreach['whole'];
	
				// If this was a required attribute, we can mark it as found.
				if ( $required ) {
					unset( $required_attrs[ strtolower( $arreach['name'] ) ] );
				}
			} elseif ( $required ) {
				// This attribute was required, but didn't pass the check. The entire tag is not allowed.
				return $stripped_tag;
			}
		}
	
		// If some required attributes weren't set, the entire tag is not allowed.
		if ( ! empty( $required_attrs ) ) {
			return $stripped_tag;
		}
	
		// Remove any "<" or ">" characters.
		$attr2 = preg_replace( '/[<>]/', '', $attr2 );
	
		return "<$element$attr2$xhtml_slash>";
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_hair' ) ) :
	function wp_kses_hair( $attr, $allowed_protocols ) {
		$attributes = array();
		$uris       = wp_kses_uri_attributes();
	
		$processor = new WP_HTML_Tag_Processor( "<wp {$attr}>" );
		$processor->next_token();
	
		$attribute_names = $processor->get_attribute_names_with_prefix( '' );
		if ( null === $attribute_names || 0 === count( $attribute_names ) ) {
			return $attributes;
		}
	
		$syntax_characters = array(
			'&' => '&amp;',
			'<' => '&lt;',
			'>' => '&gt;',
			"'" => '&apos;',
			'"' => '&quot;',
		);
	
		foreach ( $attribute_names as $name ) {
			$value   = $processor->get_attribute( $name );
			$is_bool = true === $value;
			if ( is_string( $value ) && in_array( $name, $uris, true ) ) {
				$value = wp_kses_bad_protocol( $value, $allowed_protocols );
			}
	
			// Reconstruct and normalize the attribute value.
			$recoded = $is_bool ? '' : strtr( $value, $syntax_characters );
			$whole   = $is_bool ? $name : "{$name}=\"{$recoded}\"";
	
			$attributes[ $name ] = array(
				'name'  => $name,
				'value' => $recoded,
				'whole' => $whole,
				'vless' => $is_bool ? 'y' : 'n',
			);
		}
	
		return $attributes;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_check_attr_val' ) ) :
	function wp_kses_check_attr_val( $value, $vless, $checkname, $checkvalue ) {
		$ok = true;
	
		switch ( strtolower( $checkname ) ) {
			case 'maxlen':
				/*
				 * The maxlen check makes sure that the attribute value has a length not
				 * greater than the given value. This can be used to avoid Buffer Overflows
				 * in WWW clients and various Internet servers.
				 */
	
				if ( strlen( $value ) > $checkvalue ) {
					$ok = false;
				}
				break;
	
			case 'minlen':
				/*
				 * The minlen check makes sure that the attribute value has a length not
				 * smaller than the given value.
				 */
	
				if ( strlen( $value ) < $checkvalue ) {
					$ok = false;
				}
				break;
	
			case 'maxval':
				/*
				 * The maxval check does two things: it checks that the attribute value is
				 * an integer from 0 and up, without an excessive amount of zeroes or
				 * whitespace (to avoid Buffer Overflows). It also checks that the attribute
				 * value is not greater than the given value.
				 * This check can be used to avoid Denial of Service attacks.
				 */
	
				if ( ! preg_match( '/^\s{0,6}[0-9]{1,6}\s{0,6}$/', $value ) ) {
					$ok = false;
				}
				if ( $value > $checkvalue ) {
					$ok = false;
				}
				break;
	
			case 'minval':
				/*
				 * The minval check makes sure that the attribute value is a positive integer,
				 * and that it is not smaller than the given value.
				 */
	
				if ( ! preg_match( '/^\s{0,6}[0-9]{1,6}\s{0,6}$/', $value ) ) {
					$ok = false;
				}
				if ( $value < $checkvalue ) {
					$ok = false;
				}
				break;
	
			case 'valueless':
				/*
				 * The valueless check makes sure if the attribute has a value
				 * (like `<a href="blah">`) or not (`<option selected>`). If the given value
				 * is a "y" or a "Y", the attribute must not have a value.
				 * If the given value is an "n" or an "N", the attribute must have a value.
				 */
	
				if ( strtolower( $checkvalue ) !== $vless ) {
					$ok = false;
				}
				break;
	
			case 'values':
				/*
				 * The values check is used when you want to make sure that the attribute
				 * has one of the given values.
				 */
	
				if ( ! in_array( strtolower( $value ), $checkvalue, true ) ) {
					$ok = false;
				}
				break;
	
			case 'value_callback':
				/*
				 * The value_callback check is used when you want to make sure that the attribute
				 * value is accepted by the callback function.
				 */
	
				if ( ! call_user_func( $checkvalue, $value ) ) {
					$ok = false;
				}
				break;
		} // End switch.
	
		return $ok;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_bad_protocol' ) ) :
	function wp_kses_bad_protocol( $content, $allowed_protocols ) {
		$content = wp_kses_no_null( $content );
	
		// Short-circuit if the string starts with `https://` or `http://`. Most common cases.
		if (
			( str_starts_with( $content, 'https://' ) && in_array( 'https', $allowed_protocols, true ) ) ||
			( str_starts_with( $content, 'http://' ) && in_array( 'http', $allowed_protocols, true ) )
		) {
			return $content;
		}
	
		$iterations = 0;
	
		do {
			$original_content = $content;
			$content          = wp_kses_bad_protocol_once( $content, $allowed_protocols );
		} while ( $original_content !== $content && ++$iterations < 6 );
	
		if ( $original_content !== $content ) {
			return '';
		}
	
		return $content;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_no_null' ) ) :
	function wp_kses_no_null( $content, $options = null ) {
		if ( ! isset( $options['slash_zero'] ) ) {
			$options = array( 'slash_zero' => 'remove' );
		}
	
		$content = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $content );
		if ( 'remove' === $options['slash_zero'] ) {
			$content = preg_replace( '/\\\\+0+/', '', $content );
		}
	
		return $content;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_stripslashes' ) ) :
	function wp_kses_stripslashes( $content ) {
		return preg_replace( '%\\\\"%', '"', $content );
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_array_lc' ) ) :
	function wp_kses_array_lc( $inarray ) {
		$outarray = array();
	
		foreach ( (array) $inarray as $inkey => $inval ) {
			$outkey              = strtolower( $inkey );
			$outarray[ $outkey ] = array();
	
			foreach ( (array) $inval as $inkey2 => $inval2 ) {
				$outkey2                         = strtolower( $inkey2 );
				$outarray[ $outkey ][ $outkey2 ] = $inval2;
			}
		}
	
		return $outarray;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_bad_protocol_once' ) ) :
	function wp_kses_bad_protocol_once( $content, $allowed_protocols, $count = 1 ) {
		$content  = preg_replace( '/(&#0*58(?![;0-9])|&#x0*3a(?![;a-f0-9]))/i', '$1;', $content );
		$content2 = preg_split( '/:|&#0*58;|&#x0*3a;|&colon;/i', $content, 2 );
	
		if ( isset( $content2[1] ) && ! preg_match( '%/\?%', $content2[0] ) ) {
			$content  = trim( $content2[1] );
			$protocol = wp_kses_bad_protocol_once2( $content2[0], $allowed_protocols );
			if ( 'feed:' === $protocol ) {
				if ( $count > 2 ) {
					return '';
				}
				$content = wp_kses_bad_protocol_once( $content, $allowed_protocols, ++$count );
				if ( empty( $content ) ) {
					return $content;
				}
			}
			$content = $protocol . $content;
		}
	
		return $content;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_bad_protocol_once2' ) ) :
	function wp_kses_bad_protocol_once2( $scheme, $allowed_protocols ) {
		$scheme = wp_kses_decode_entities( $scheme );
		$scheme = preg_replace( '/\s/', '', $scheme );
		$scheme = wp_kses_no_null( $scheme );
		$scheme = strtolower( $scheme );
	
		$allowed = array_any( (array) $allowed_protocols, fn( $protocol ) => strtolower( $protocol ) === $scheme );
	
		if ( $allowed ) {
			return "$scheme:";
		} else {
			return '';
		}
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_normalize_entities' ) ) :
	function wp_kses_normalize_entities( $content, $context = 'html' ) {
		// Disarm all entities by converting & to &amp;
		$content = str_replace( '&', '&amp;', $content );
	
		/*
		 * Decode any character references that are now double-encoded.
		 *
		 * It's important that the following normalizations happen in the correct order.
		 *
		 * At this point, all `&` have been transformed to `&amp;`. Double-encoded named character
		 * references like `&amp;amp;` will be decoded back to their single-encoded form `&amp;`.
		 *
		 * First, numeric (decimal and hexadecimal) character references must be handled so that
		 * `&amp;#09;` becomes `&#9;`. If the named character references were handled first, there
		 * would be no way to know whether the double-encoded character reference had been produced
		 * in this function or was the original input.
		 *
		 * Consider the two examples, first with named entity decoding followed by numeric
		 * entity decoding. We'll use U+002E FULL STOP (.) in our example, this table follows the
		 * string processing from left to right:
		 *
		 * | Input        | &-encoded        | Named ref double-decoded  | Numeric ref double-decoded |
		 * | ------------ | ---------------- | ------------------------- | -------------------------- |
		 * | `&#x2E;`     | `&amp;#x2E;`     | `&amp;#x2E;`              | `&#x2E;`                   |
		 * | `&amp;#x2E;` | `&amp;amp;#x2E;` | `&amp;#x2E;`              | `&#x2E;`                   |
		 *
		 * Notice in the example above that different inputs result in the same result. The second case
		 * was not normalized and produced HTML that is semantically different from the input.
		 *
		 * | Input        | &-encoded        |  Numeric ref double-decoded | Named ref double-decoded |
		 * | ------------ | ---------------- | --------------------------- | ------------------------ |
		 * | `&#x2E;`     | `&amp;#x2E;`     | `&#x2E;`                    | `&#x2E;`                 |
		 * | `&amp;#x2E;` | `&amp;amp;#x2E;` | `&amp;amp;#x2E;`            | `&amp;#x2E;`             |
		 *
		 * Here, each input is normalized to an appropriate output.
		 */
		$content = preg_replace_callback( '/&amp;#(0*[1-9][0-9]{0,6});/', 'wp_kses_normalize_entities2', $content );
		$content = preg_replace_callback( '/&amp;#[Xx](0*[1-9A-Fa-f][0-9A-Fa-f]{0,5});/', 'wp_kses_normalize_entities3', $content );
		if ( 'xml' === $context ) {
			$content = preg_replace_callback( '/&amp;([A-Za-z]{2,8}[0-9]{0,2});/', 'wp_kses_xml_named_entities', $content );
		} else {
			$content = preg_replace_callback( '/&amp;([A-Za-z]{2,8}[0-9]{0,2});/', 'wp_kses_named_entities', $content );
		}
	
		return $content;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_normalize_entities2' ) ) :
	function wp_kses_normalize_entities2( $matches ) {
		if ( empty( $matches[1] ) ) {
			return '';
		}
	
		$i = $matches[1];
	
		if ( valid_unicode( $i ) ) {
			$i = str_pad( ltrim( $i, '0' ), 3, '0', STR_PAD_LEFT );
			$i = "&#$i;";
		} else {
			$i = "&amp;#$i;";
		}
	
		return $i;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_kses_decode_entities' ) ) :
	function wp_kses_decode_entities( $content ) {
		$content = preg_replace_callback( '/&#([0-9]+);/', '_wp_kses_decode_entities_chr', $content );
		$content = preg_replace_callback( '/&#[Xx]([0-9A-Fa-f]+);/', '_wp_kses_decode_entities_chr_hexdec', $content );
	
		return $content;
	}
endif;

// wp-includes/kses.php (WP 7.2)
if( ! function_exists( 'wp_filter_kses' ) ) :
	function wp_filter_kses( $data ) {
		return addslashes( wp_kses( stripslashes( $data ), current_filter() ) );
	}
endif;

