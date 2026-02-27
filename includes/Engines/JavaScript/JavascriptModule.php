<?php

namespace MediaWiki\Extension\Scribunto\Engines\JavaScript;

use MediaWiki\Extension\Scribunto\ScribuntoException;
use MediaWiki\Extension\Scribunto\ScribuntoModuleBase;
use MediaWiki\Status\Status;

class JavascriptModule extends ScribuntoModuleBase {

	private $jsCode;

	public function __construct( JavaScriptEngine $engine, $code, $chunkName ) {
		parent::__construct( $engine, $code, $chunkName );
		$this->jsCode = $code;
	}

	/**
	 * don't bother RN
	 */
	public function validate(): Status
	{
		return Status::newGood();
	}


	/**
	 * @inheritDoc
	 */
	public function invoke($name, $frame)
	{
		/** @var JavaScriptEngine $engine */
		$engine = $this->getEngine();

		// get the args - note, this will only be the args passed to the current frame;
		// inside the module the user must call frame.getParent() to get the parent frame
		// and then call .getArgs() on that
		$args = $frame->getArguments();

		$payload = [
			"action" => "invoke",
			"code" => $this->jsCode,
			"function" => $name,
			"args" => $args,
		];

		$response = $engine->queryQuickJS( $payload );

		if ( !$response['success'] ) {
			throw new ScribuntoException( "JavaScript error: " . $response['error'] );
		}

		return $response['result'];
	}
}
