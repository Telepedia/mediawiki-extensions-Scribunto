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

		$engine->send( [
			"action" => "invoke",
			"code" => $this->jsCode,
			"function" => $name,
			"args" => $frame->getArguments()
		] );

		while ( true ) {
			$response = $engine->receive();

			if ( !$response ) {
				throw new ScribuntoException( "JavaScript process exited unexpectedly." );
			}

			// the first scenario is that QuickJS finished its execution without requiring any further input from
			// MediaWiki; if so, we can simply return the result back to MediaWiki
			if ( $response['type'] === 'return' ) {
				if ( !$response['success'] ) {
					throw new ScribuntoException( "JavaScript error: " . $response['error'] );
				}
				return $response['result'];
			}

			// the second scenario is that QuickJS requested further information via a callback and MediaWiki needs
			// to do some processing and return the response back - after that, we will enter the loop again until
			// we hit $response['type'] === 'return'
			elseif ( $response['type'] === 'call' ) {
				$func = $response['func'];
				$res = null;

				if ( $func === 'getParentArgs' ) {
					$parentFrame = $frame->parent;

					$res = [];

					if ( $parentFrame ) {
						$res = $parentFrame->getArguments();
					}
				} elseif ( $func === 'getTitle' ) {
					$res = $frame->getTitle()->getPrefixedText();
				}

				$engine->send( [
					'status' => 'ok',
					'result' => $res
				] );
			} else {
				$engine->send( [
					'status' => 'error',
					'error' => "Unknown or unsupported PHP function: $func"
				] );
			}
		}
	}
}
