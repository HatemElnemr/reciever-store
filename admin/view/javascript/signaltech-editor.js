if (window.CKEDITOR) {
	CKEDITOR.on('instanceReady', function (event) {
		event.editor.document.appendStyleText('body { background: #0b0d12 !important; color: #f9fafb !important; font-family: "IBM Plex Sans", "IBM Plex Sans Arabic", sans-serif; } a { color: #b6ff5c; } ::selection { background: rgba(182, 255, 92, .3); }');
	});
}
