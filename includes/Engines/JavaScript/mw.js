import * as std from "std"; // this is NOT safe - however this is a POC that we can indeed embed QuickJS into MediaWiki.

function main() {
	// Loop continuously and await input from MediaWiki
	while ( true ) {
		let line = std.in.getline();
		// if PHP disconnects, stop looping
		if ( !line ) break;

		try {
			let request = JSON.parse( line );
			let result;

			// only handle invoke
			if ( request.action === "invoke" ) {
				// We assume that the user input passed returns is of the object form of exported functions
				// e.g., return { main: function() { return "Hello world!"; } }
				let loadModule = new Function( request.code );
				let exports = loadModule();

				// check if the function they tried to invoke actually exists - if it doesn't, return this
				// so that we can detect it later in PHP and display it like Lua does.
				if ( typeof exports[ request.function ] !== "function" ) {
					throw new Error( `Function '${request.function}' was not found in the module.` );
				}

				// mock Scribunto 'frame' object - this probably needs some work
				let frame = {
					args: request.args || {}
				}

				result = exports[ request.function ]( frame );
			}

			let response = JSON.stringify( { success: true, result: result } );
			std.out.printf( "%s\n", response );

			// flush the buffer - PHP hangs forever waiting for data that is stuck in the pipe otherwise
			std.out.flush();

		} catch ( e ) {
			let errResponse = JSON.stringify( { success: false, error: e.toString() } );
			std.out.printf( "%s\n", errResponse );
			std.out.flush();
		}
	}
}

main();
