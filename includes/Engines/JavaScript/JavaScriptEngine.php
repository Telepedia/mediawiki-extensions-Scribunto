<?php

namespace MediaWiki\Extension\Scribunto\Engines\JavaScript;

use MediaWiki\Extension\Scribunto\ScribuntoEngineBase;

class JavaScriptEngine extends ScribuntoEngineBase {

	/**
	 * @var resource|null
	 */
	private $process = null;

	/**
	 * @var array
	 */
	private array $pipes = [];

	public function __construct( array $options ) {
		parent::__construct( $options );

		// start QuickJS
		$this->startQuickJS();
	}

	/**
	 * This is a proof of concept - it uses QuickJS without any hardening as a POC.
	 * Ideally this would not be the QJS binary, but would be a hardened version provided through a
	 * PHP Ext to allow us to disable std et al to prevent RCE and XSS
	 * @return void
	 */
	private function startQuickJS(): void
	{
		$descriptorSpec = [
			0 => ['pipe', 'r'], // stdin
			1 => ['pipe', 'w'], // stdout
			2 => ['pipe', 'w'], // stderr
		];

		$quickJS = __DIR__ . "/qjs";
		$mwJS = __DIR__ . "/mw.js";

		// not really safe here but ah POC!
		$this->process = proc_open(
			$quickJS . ' ' . escapeshellarg( $mwJS ), $descriptorSpec, $this->pipes
		);
	}

	/**
	 * Send a payload to QuickJS - this is used to A) first send the module for evaluation,
	 * and also to return a response if QuickJS needed extra information (ie, if the user called frame.getParent() )
	 * @param array $payload
	 * @return void [writes to pipe]
	 */
	public function send( array $payload ): void {
		$json = json_encode( $payload ) . "\n";
		fwrite( $this->pipes[0], $json );
		fflush( $this->pipes[0] );
	}

	/**
	 * Receive a response from QuickJS
	 * @return ?array
	 */
	public function receive(): ?array {
		$response = fgets( $this->pipes[1] );
		if ( $response === false ) {
			// pipe died or process closed :(
			return null;
		}
		return json_decode( $response, true );
	}

	/**
	 * When this class is cleaned up, close all of our resources and shut down the
	 * QuickJS process
	 */
	public function __destruct() {
		if ( is_resource( $this->process ) ) {
			fclose( $this->pipes[1] );
			fclose( $this->pipes[2] );
			fclose( $this->pipes[0] );
			proc_close( $this->process );
		}
	}

	/**
	 * @inheritDoc
	 */
	protected function newModule( $text, $chunkName ): JavascriptModule
	{
		return new JavascriptModule( $this, $text, $chunkName );
	}

	/**
	 * not implemented at the moment for this POC
	 */
	public function runConsole( array $params )
	{
		// no-op for now thank you!
	}

	/**
	 * @inheritDoc
	 */
	public function getSoftwareInfo( array &$software ): void
	{
		$software['[https://bellard.org/quickjs/ QuickJS]'] = 'POC (LuaStandalone style)';
	}

	/**
	 * @inheritDoc
	 */
	public function getCodeEditorLanguage(): string {
		return 'javascript';
	}

	/**
	 * @inheritDoc
	 */
	public function getGeSHiLanguage(): false|string {
		return 'javascript';
	}
}
