using System;
using System.Collections.Generic;
using System.Drawing;
using System.IO;
using System.Net;
using System.Net.Sockets;
using System.Runtime.InteropServices;
using System.Text;
using System.Threading;
using System.Windows.Forms;
using System.Drawing.Printing;

namespace KspRawPrintBridge
{
    static class WinSpool
    {
        [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Ansi)]
        public class DOCINFOA
        {
            [MarshalAs(UnmanagedType.LPStr)] public string pDocName;
            [MarshalAs(UnmanagedType.LPStr)] public string pOutputFile;
            [MarshalAs(UnmanagedType.LPStr)] public string pDataType;
        }

        [DllImport("winspool.Drv", EntryPoint = "OpenPrinterA", SetLastError = true, CharSet = CharSet.Ansi, ExactSpelling = true, CallingConvention = CallingConvention.StdCall)]
        public static extern bool OpenPrinter([MarshalAs(UnmanagedType.LPStr)] string szPrinter, out IntPtr hPrinter, IntPtr pd);

        [DllImport("winspool.Drv", EntryPoint = "ClosePrinter", SetLastError = true, ExactSpelling = true, CallingConvention = CallingConvention.StdCall)]
        public static extern bool ClosePrinter(IntPtr hPrinter);

        [DllImport("winspool.Drv", EntryPoint = "StartDocPrinterA", SetLastError = true, CharSet = CharSet.Ansi, ExactSpelling = true, CallingConvention = CallingConvention.StdCall)]
        public static extern bool StartDocPrinter(IntPtr hPrinter, int level, [In, MarshalAs(UnmanagedType.LPStruct)] DOCINFOA di);

        [DllImport("winspool.Drv", EntryPoint = "EndDocPrinter", SetLastError = true, ExactSpelling = true, CallingConvention = CallingConvention.StdCall)]
        public static extern bool EndDocPrinter(IntPtr hPrinter);

        [DllImport("winspool.Drv", EntryPoint = "StartPagePrinter", SetLastError = true, ExactSpelling = true, CallingConvention = CallingConvention.StdCall)]
        public static extern bool StartPagePrinter(IntPtr hPrinter);

        [DllImport("winspool.Drv", EntryPoint = "EndPagePrinter", SetLastError = true, ExactSpelling = true, CallingConvention = CallingConvention.StdCall)]
        public static extern bool EndPagePrinter(IntPtr hPrinter);

        [DllImport("winspool.Drv", EntryPoint = "WritePrinter", SetLastError = true, ExactSpelling = true, CallingConvention = CallingConvention.StdCall)]
        public static extern bool WritePrinter(IntPtr hPrinter, IntPtr pBytes, int dwCount, out int dwWritten);

        public static bool SendRawBytes(string printerName, byte[] bytes, string docName, out string errorMsg)
        {
            errorMsg = "";
            IntPtr hPrinter = IntPtr.Zero;
            DOCINFOA di = new DOCINFOA();
            di.pDocName = docName;
            di.pDataType = "RAW";

            if (!OpenPrinter(printerName, out hPrinter, IntPtr.Zero))
            {
                errorMsg = "Gagal membuka printer '" + printerName + "' (Win32=" + Marshal.GetLastWin32Error() + ")";
                return false;
            }

            bool ok = false;
            try
            {
                if (!StartDocPrinter(hPrinter, 1, di))
                {
                    errorMsg = "StartDocPrinter gagal (Win32=" + Marshal.GetLastWin32Error() + ")";
                    return false;
                }
                try
                {
                    if (!StartPagePrinter(hPrinter))
                    {
                        errorMsg = "StartPagePrinter gagal (Win32=" + Marshal.GetLastWin32Error() + ")";
                        return false;
                    }
                    try
                    {
                        IntPtr pUnmanagedBytes = Marshal.AllocCoTaskMem(bytes.Length);
                        try
                        {
                            Marshal.Copy(bytes, 0, pUnmanagedBytes, bytes.Length);
                            int written = 0;
                            ok = WritePrinter(hPrinter, pUnmanagedBytes, bytes.Length, out written);
                            if (!ok)
                            {
                                errorMsg = "WritePrinter gagal (Win32=" + Marshal.GetLastWin32Error() + ")";
                            }
                        }
                        finally
                        {
                            Marshal.FreeCoTaskMem(pUnmanagedBytes);
                        }
                    }
                    finally
                    {
                        EndPagePrinter(hPrinter);
                    }
                }
                finally
                {
                    EndDocPrinter(hPrinter);
                }
            }
            finally
            {
                ClosePrinter(hPrinter);
            }
            return ok;
        }
    }

    static class Program
    {
        const int PORT = 9199;
        static string _selectedPrinter = "";
        static NotifyIcon _trayIcon;
        static TcpListener _listener;
        static volatile bool _running = true;

        static string ConfigDir
        {
            get { return Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), "KspRawPrintBridge"); }
        }

        static string ConfigFile
        {
            get { return Path.Combine(ConfigDir, "printer.txt"); }
        }

        [STAThread]
        static void Main(string[] args)
        {
            bool createdNew = false;
            Mutex mutex = new Mutex(true, "Local\\KspRawPrintBridge_9199", out createdNew);
            if (!createdNew)
            {
                return;
            }

            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);

            LoadOrDetectPrinter();
            StartServer();

            _trayIcon = new NotifyIcon();
            _trayIcon.Icon = SystemIcons.Application;
            _trayIcon.Text = "KSP Raw Print Bridge (:9199) - " + _selectedPrinter;
            _trayIcon.Visible = true;
            BuildContextMenu();

            _trayIcon.ShowBalloonTip(3000, "KSP Raw Print Bridge Aktif", "Siap cetak struk langsung ke: " + _selectedPrinter, ToolTipIcon.Info);

            Application.Run();

            _running = false;
            try { if (_listener != null) _listener.Stop(); } catch { }
            try { if (_trayIcon != null) _trayIcon.Visible = false; } catch { }
            GC.KeepAlive(mutex);
        }

        static void LoadOrDetectPrinter()
        {
            try
            {
                if (File.Exists(ConfigFile))
                {
                    string saved = File.ReadAllText(ConfigFile, Encoding.UTF8).Trim();
                    if (!string.IsNullOrEmpty(saved) && IsPrinterInstalled(saved))
                    {
                        _selectedPrinter = saved;
                        return;
                    }
                }
            }
            catch { }

            foreach (string p in PrinterSettings.InstalledPrinters)
            {
                if (string.Equals(p, "POS PRINT", StringComparison.OrdinalIgnoreCase))
                {
                    _selectedPrinter = p;
                    return;
                }
            }
            foreach (string p in PrinterSettings.InstalledPrinters)
            {
                if (p.IndexOf("POS", StringComparison.OrdinalIgnoreCase) >= 0)
                {
                    _selectedPrinter = p;
                    return;
                }
            }

            try
            {
                PrinterSettings ps = new PrinterSettings();
                _selectedPrinter = ps.PrinterName;
            }
            catch
            {
                _selectedPrinter = "POS PRINT";
            }
        }

        static bool IsPrinterInstalled(string name)
        {
            foreach (string p in PrinterSettings.InstalledPrinters)
            {
                if (string.Equals(p, name, StringComparison.OrdinalIgnoreCase)) return true;
            }
            return false;
        }

        static void SaveSelectedPrinter(string name)
        {
            _selectedPrinter = name;
            try
            {
                if (!Directory.Exists(ConfigDir)) Directory.CreateDirectory(ConfigDir);
                File.WriteAllText(ConfigFile, name, Encoding.UTF8);
            }
            catch { }
            if (_trayIcon != null)
            {
                _trayIcon.Text = "KSP Raw Print Bridge (:9199) - " + _selectedPrinter;
                BuildContextMenu();
            }
        }

        static void BuildContextMenu()
        {
            ContextMenuStrip menu = new ContextMenuStrip();

            ToolStripMenuItem header = new ToolStripMenuItem("KSP Raw Print Bridge (Port " + PORT + ")");
            header.Enabled = false;
            menu.Items.Add(header);

            ToolStripMenuItem printerMenu = new ToolStripMenuItem("Printer Aktif: " + _selectedPrinter);
            foreach (string p in PrinterSettings.InstalledPrinters)
            {
                string pName = p;
                ToolStripMenuItem item = new ToolStripMenuItem(pName);
                item.Checked = string.Equals(pName, _selectedPrinter, StringComparison.OrdinalIgnoreCase);
                item.Click += delegate { SaveSelectedPrinter(pName); };
                printerMenu.DropDownItems.Add(item);
            }
            menu.Items.Add(printerMenu);

            menu.Items.Add(new ToolStripSeparator());

            ToolStripMenuItem testItem = new ToolStripMenuItem("Cetak Test Struk");
            testItem.Click += delegate
            {
                string err;
                string sample =
                    "  KSP Metland Cileungsi (Pusat)\n" +
                    "================================\n" +
                    "TES KONEKSI RAW PRINT BRIDGE\n" +
                    "Printer : " + _selectedPrinter + "\n" +
                    "Status  : SIAP (TANPA FORM FEED)\n" +
                    "********************************";
                if (!PrintThermalText(_selectedPrinter, sample, 3, out err))
                {
                    MessageBox.Show("Gagal test cetak:\n" + err, "KSP Raw Print Bridge", MessageBoxButtons.OK, MessageBoxIcon.Error);
                }
            };
            menu.Items.Add(testItem);

            ToolStripMenuItem exitItem = new ToolStripMenuItem("Keluar");
            exitItem.Click += delegate
            {
                _running = false;
                try { if (_listener != null) _listener.Stop(); } catch { }
                if (_trayIcon != null) _trayIcon.Visible = false;
                Application.Exit();
            };
            menu.Items.Add(exitItem);

            _trayIcon.ContextMenuStrip = menu;
        }

        static void StartServer()
        {
            _listener = new TcpListener(IPAddress.Loopback, PORT);
            _listener.Start();

            Thread t = new Thread(delegate()
            {
                while (_running)
                {
                    try
                    {
                        TcpClient client = _listener.AcceptTcpClient();
                        ThreadPool.QueueUserWorkItem(HandleClient, client);
                    }
                    catch
                    {
                        if (!_running) break;
                    }
                }
            });
            t.IsBackground = true;
            t.Start();
        }

        static void HandleClient(object obj)
        {
            TcpClient client = (TcpClient)obj;
            try
            {
                client.ReceiveTimeout = 5000;
                client.SendTimeout = 5000;
                NetworkStream stream = client.GetStream();

                byte[] buf = new byte[4096];
                MemoryStream ms = new MemoryStream();
                int headerEnd = -1;
                int contentLength = 0;

                // Read until full HTTP headers arrive
                while (true)
                {
                    int read = stream.Read(buf, 0, buf.Length);
                    if (read <= 0) break;
                    ms.Write(buf, 0, read);

                    byte[] cur = ms.ToArray();
                    string s = Encoding.ASCII.GetString(cur);
                    headerEnd = s.IndexOf("\r\n\r\n");
                    if (headerEnd >= 0)
                    {
                        string headersPart = s.Substring(0, headerEnd);
                        foreach (string line in headersPart.Split(new string[] { "\r\n" }, StringSplitOptions.RemoveEmptyEntries))
                        {
                            if (line.StartsWith("Content-Length:", StringComparison.OrdinalIgnoreCase))
                            {
                                int.TryParse(line.Substring(15).Trim(), out contentLength);
                            }
                        }
                        int bodyHave = cur.Length - (headerEnd + 4);
                        while (bodyHave < contentLength)
                        {
                            int r2 = stream.Read(buf, 0, buf.Length);
                            if (r2 <= 0) break;
                            ms.Write(buf, 0, r2);
                            bodyHave += r2;
                        }
                        break;
                    }
                    if (ms.Length > 1048576) break;
                }

                byte[] allBytes = ms.ToArray();
                if (headerEnd < 0) return;

                string reqHeader = Encoding.ASCII.GetString(allBytes, 0, headerEnd);
                string firstLine = reqHeader.Split(new string[] { "\r\n" }, StringSplitOptions.None)[0];
                string[] parts = firstLine.Split(' ');
                string method = parts.Length > 0 ? parts[0].ToUpper() : "GET";
                string path = parts.Length > 1 ? parts[1] : "/";

                int qIdx = path.IndexOf('?');
                if (qIdx >= 0) path = path.Substring(0, qIdx);

                string body = "";
                if (allBytes.Length > headerEnd + 4)
                {
                    int len = Math.Min(contentLength > 0 ? contentLength : (allBytes.Length - (headerEnd + 4)), allBytes.Length - (headerEnd + 4));
                    body = Encoding.UTF8.GetString(allBytes, headerEnd + 4, len);
                }

                if (method == "OPTIONS")
                {
                    SendResponse(stream, "204 No Content", "");
                    return;
                }

                if (method == "GET" && (path == "/" || path == "/status"))
                {
                    string json = "{\"ok\":true,\"version\":\"1.0\",\"printer\":\"" + EscapeJson(_selectedPrinter) + "\"}";
                    SendResponse(stream, "200 OK", json);
                    return;
                }

                if (method == "POST" && path == "/print")
                {
                    string text = ExtractJsonString(body, "text");
                    if (text == null) text = body;

                    string reqPrinter = ExtractJsonString(body, "printer");
                    string targetPrinter = !string.IsNullOrEmpty(reqPrinter) ? reqPrinter : _selectedPrinter;

                    int trailing = 3;
                    string trailingStr = ExtractJsonScalar(body, "trailingLines");
                    if (!string.IsNullOrEmpty(trailingStr))
                    {
                        int parsed;
                        if (int.TryParse(trailingStr, out parsed) && parsed >= 0 && parsed <= 10) trailing = parsed;
                    }

                    if (string.IsNullOrEmpty(text))
                    {
                        SendResponse(stream, "400 Bad Request", "{\"ok\":false,\"error\":\"Teks struk kosong\"}");
                        return;
                    }

                    string err;
                    if (PrintThermalText(targetPrinter, text, trailing, out err))
                    {
                        SendResponse(stream, "200 OK", "{\"ok\":true,\"printer\":\"" + EscapeJson(targetPrinter) + "\"}");
                    }
                    else
                    {
                        SendResponse(stream, "500 Internal Server Error", "{\"ok\":false,\"error\":\"" + EscapeJson(err) + "\"}");
                    }
                    return;
                }

                SendResponse(stream, "404 Not Found", "{\"ok\":false,\"error\":\"Not found\"}");
            }
            catch { }
            finally
            {
                try { client.Close(); } catch { }
            }
        }

        static bool PrintThermalText(string printerName, string rawText, int trailingLines, out string errorMsg)
        {
            string normalized = rawText.Replace("\r\n", "\n").Replace("\r", "\n");
            // Replace common Unicode chars that 58mm printers don't support cleanly in codepage 437
            normalized = normalized
                .Replace("\u2265", ">=")
                .Replace("\u2264", "<=")
                .Replace("\u2022", "*")
                .Replace("\u00D7", "x")
                .Replace("\u2013", "-")
                .Replace("\u2014", "-");

            string[] lines = normalized.Split('\n');
            StringBuilder sb = new StringBuilder();
            foreach (string ln in lines)
            {
                sb.Append(ln).Append("\r\n");
            }
            for (int i = 0; i < trailingLines; i++)
            {
                sb.Append("\r\n");
            }

            byte[] textBytes = Encoding.GetEncoding(437).GetBytes(sb.ToString());
            // Prepend ESC @ (0x1B 0x40) to reset printer state without sending FormFeed (0x0C)
            byte[] payload = new byte[2 + textBytes.Length];
            payload[0] = 0x1B;
            payload[1] = 0x40;
            Buffer.BlockCopy(textBytes, 0, payload, 2, textBytes.Length);

            return WinSpool.SendRawBytes(printerName, payload, "KSP Struk", out errorMsg);
        }

        static void SendResponse(NetworkStream stream, string status, string jsonBody)
        {
            byte[] bodyBytes = Encoding.UTF8.GetBytes(jsonBody ?? "");
            StringBuilder hdr = new StringBuilder();
            hdr.Append("HTTP/1.1 ").Append(status).Append("\r\n");
            hdr.Append("Content-Type: application/json; charset=utf-8\r\n");
            hdr.Append("Content-Length: ").Append(bodyBytes.Length).Append("\r\n");
            hdr.Append("Access-Control-Allow-Origin: *\r\n");
            hdr.Append("Access-Control-Allow-Methods: GET, POST, OPTIONS\r\n");
            hdr.Append("Access-Control-Allow-Headers: Content-Type, Access-Control-Request-Private-Network\r\n");
            hdr.Append("Access-Control-Allow-Private-Network: true\r\n");
            hdr.Append("Connection: close\r\n\r\n");

            byte[] hdrBytes = Encoding.ASCII.GetBytes(hdr.ToString());
            stream.Write(hdrBytes, 0, hdrBytes.Length);
            if (bodyBytes.Length > 0) stream.Write(bodyBytes, 0, bodyBytes.Length);
            stream.Flush();
        }

        static string EscapeJson(string s)
        {
            if (s == null) return "";
            return s.Replace("\\", "\\\\").Replace("\"", "\\\"").Replace("\r", "\\r").Replace("\n", "\\n");
        }

        static string ExtractJsonString(string json, string key)
        {
            if (string.IsNullOrEmpty(json)) return null;
            string pattern = "\"" + key + "\"";
            int idx = json.IndexOf(pattern, StringComparison.Ordinal);
            if (idx < 0) return null;
            int colon = json.IndexOf(':', idx + pattern.Length);
            if (colon < 0) return null;
            int i = colon + 1;
            while (i < json.Length && char.IsWhiteSpace(json[i])) i++;
            if (i >= json.Length || json[i] != '"') return null;
            i++;
            StringBuilder sb = new StringBuilder();
            while (i < json.Length)
            {
                char c = json[i++];
                if (c == '"') return sb.ToString();
                if (c == '\\' && i < json.Length)
                {
                    char esc = json[i++];
                    switch (esc)
                    {
                        case '"': sb.Append('"'); break;
                        case '\\': sb.Append('\\'); break;
                        case '/': sb.Append('/'); break;
                        case 'b': sb.Append('\b'); break;
                        case 'f': sb.Append('\f'); break;
                        case 'n': sb.Append('\n'); break;
                        case 'r': sb.Append('\r'); break;
                        case 't': sb.Append('\t'); break;
                        case 'u':
                            if (i + 4 <= json.Length)
                            {
                                int code;
                                if (int.TryParse(json.Substring(i, 4), System.Globalization.NumberStyles.HexNumber, null, out code))
                                {
                                    sb.Append((char)code);
                                    i += 4;
                                }
                            }
                            break;
                        default: sb.Append(esc); break;
                    }
                }
                else
                {
                    sb.Append(c);
                }
            }
            return null;
        }

        static string ExtractJsonScalar(string json, string key)
        {
            if (string.IsNullOrEmpty(json)) return null;
            string pattern = "\"" + key + "\"";
            int idx = json.IndexOf(pattern, StringComparison.Ordinal);
            if (idx < 0) return null;
            int colon = json.IndexOf(':', idx + pattern.Length);
            if (colon < 0) return null;
            int i = colon + 1;
            while (i < json.Length && char.IsWhiteSpace(json[i])) i++;
            int start = i;
            while (i < json.Length && (char.IsDigit(json[i]) || json[i] == '-')) i++;
            if (i > start) return json.Substring(start, i - start);
            return null;
        }
    }
}
