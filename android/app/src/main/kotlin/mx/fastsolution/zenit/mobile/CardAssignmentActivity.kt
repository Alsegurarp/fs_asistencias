package mx.fastsolution.zenit.mobile

import android.annotation.SuppressLint
import android.content.Context
import android.content.Intent
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import android.view.MotionEvent
import android.webkit.CookieManager
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebStorage
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.activity.ComponentActivity
import androidx.activity.compose.BackHandler
import androidx.activity.compose.setContent
import androidx.compose.foundation.layout.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.unit.dp
import androidx.compose.ui.viewinterop.AndroidView
import mx.fastsolution.zenit.mobile.capture.PortalLinks
import mx.fastsolution.zenit.mobile.data.PreparedCard

/**
 * Abre en la terminal el detalle de una tarjeta recién preparada para que RH o
 * Administración la asignen con su propia cuenta y segundo factor. La terminal
 * sigue sin permiso para asignar: quien asigna es la persona que inicia sesión.
 *
 * La terminal es un teléfono compartido que se queda en la sede, así que la
 * sesión del portal no sobrevive a esta pantalla: se borran cookies y
 * almacenamiento al abrirla y al cerrarla, sólo navega dentro del servidor
 * vinculado y se cierra sola tras unos minutos sin uso.
 */
class CardAssignmentActivity : ComponentActivity() {
    private val handler = Handler(Looper.getMainLooper())
    private val closeForInactivity = Runnable { finish() }
    private var browser: WebView? = null

    @SuppressLint("SetJavaScriptEnabled")
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        val baseUrl = intent.getStringExtra(EXTRA_BASE_URL).orEmpty()
        val label = intent.getStringExtra(EXTRA_LABEL).orEmpty()
        val url = PortalLinks.cardAssignment(baseUrl, intent.getStringExtra(EXTRA_CARD_ID).orEmpty())
        if (url == null) { finish(); return }
        // Una sesión que quedó de un cierre inesperado no se reutiliza.
        if (savedInstanceState == null) forgetPortalSession()
        setContent {
            var loading by remember { mutableStateOf(true) }
            var error by remember { mutableStateOf("") }
            BackHandler { if (browser?.canGoBack() == true) browser?.goBack() else finish() }
            MaterialTheme(colorScheme = ZenitColors, shapes = ZenitShapes) {
                Surface(Modifier.fillMaxSize()) {
                    Column(Modifier.fillMaxSize().safeDrawingPadding()) {
                        ZenitHeader("Asignar $label", subtitle = "Inicie sesión con su cuenta de RH o Administración.", onBack = { finish() },
                            trailing = {
                                TextButton(onClick = { finish() }, colors = ButtonDefaults.textButtonColors(contentColor = Color.White)) { Text("Terminar") }
                            })
                        if (loading) LinearProgressIndicator(Modifier.fillMaxWidth())
                        if (error.isNotBlank()) Text(error, Modifier.padding(16.dp), color = MaterialTheme.colorScheme.error)
                        AndroidView(
                            modifier = Modifier.fillMaxSize(),
                            factory = { context ->
                                WebView(context).apply {
                                    settings.javaScriptEnabled = true
                                    settings.domStorageEnabled = true
                                    settings.allowFileAccess = false
                                    settings.allowContentAccess = false
                                    settings.setGeolocationEnabled(false)
                                    settings.setSupportMultipleWindows(false)
                                    webViewClient = object : WebViewClient() {
                                        override fun shouldOverrideUrlLoading(view: WebView, request: WebResourceRequest): Boolean {
                                            val inside = PortalLinks.allowed(request.url.toString(), baseUrl)
                                            if (!inside && request.isForMainFrame) error = "Esta pantalla sólo abre el portal de Zenit."
                                            return !inside
                                        }

                                        override fun onPageStarted(view: WebView, url: String, favicon: android.graphics.Bitmap?) {
                                            loading = true
                                            error = ""
                                        }

                                        override fun onPageFinished(view: WebView, url: String) {
                                            loading = false
                                        }

                                        override fun onReceivedError(view: WebView, request: WebResourceRequest, failure: WebResourceError) {
                                            if (request.isForMainFrame) {
                                                loading = false
                                                error = "No se pudo abrir el portal. Revise la conexión y vuelva a intentarlo."
                                            }
                                        }
                                    }
                                    browser = this
                                    loadUrl(url)
                                }
                            },
                        )
                    }
                }
            }
        }
        restartInactivityTimer()
    }

    override fun dispatchTouchEvent(event: MotionEvent): Boolean {
        restartInactivityTimer()
        return super.dispatchTouchEvent(event)
    }

    override fun onDestroy() {
        handler.removeCallbacks(closeForInactivity)
        browser?.apply { stopLoading(); clearHistory(); clearCache(true); destroy() }
        browser = null
        if (isFinishing) forgetPortalSession()
        super.onDestroy()
    }

    private fun restartInactivityTimer() {
        handler.removeCallbacks(closeForInactivity)
        handler.postDelayed(closeForInactivity, INACTIVITY_MS)
    }

    /** La app no usa WebView en otro lugar: borrar todo sólo afecta al portal. */
    private fun forgetPortalSession() {
        CookieManager.getInstance().apply { removeAllCookies(null); removeSessionCookies(null); flush() }
        WebStorage.getInstance().deleteAllData()
    }

    companion object {
        private const val EXTRA_CARD_ID = "cardId"
        private const val EXTRA_LABEL = "label"
        private const val EXTRA_BASE_URL = "baseUrl"
        /** Sin tocar la pantalla este tiempo, se cierra y se borra la sesión. */
        private const val INACTIVITY_MS = 5 * 60 * 1000L

        fun intent(context: Context, card: PreparedCard): Intent = Intent(context, CardAssignmentActivity::class.java)
            .putExtra(EXTRA_CARD_ID, card.id)
            .putExtra(EXTRA_LABEL, card.label)
            .putExtra(EXTRA_BASE_URL, card.baseUrl)
    }
}
