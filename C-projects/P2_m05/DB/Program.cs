namespace DB;

// Program - starta WinForms-applikationen
internal static class Program
{
    [STAThread]
    private static void Main()
    {
        // Initiera standardkonfiguration och starta huvudform
        ApplicationConfiguration.Initialize();
        Application.Run(new MainForm());
    }
}
