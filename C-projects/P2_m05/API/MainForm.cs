namespace API_;

// MainForm - hantera hela API-flodet
// Bygg UI, hamta fordonsdata och visa JSON steg for steg
public class MainForm : Form
{
    // Definiera UI-kontroller for inmatning och sokning
    private readonly Label lblRegNr = new();
    private readonly TextBox txtRegNr = new();
    private readonly Button btnSearch = new();

    // Visa hela JSON-svaret till hoger for felsokning och larande
    private readonly RichTextBox txtRawJson = new();

    // Visa utvalda fordonsfalt i tabellen till vanster
    private readonly TableLayoutPanel tlpCarInfo = new();

    // Lagga varde-labels i kolumn 2 i tabellen
    private readonly Label lblValueRegNr = new();
    private readonly Label lblValueType = new();
    private readonly Label lblValueMake = new();
    private readonly Label lblValueModel = new();
    private readonly Label lblValueModelYear = new();
    private readonly Label lblValueColor = new();

    private readonly BiluppgifterApiClient apiClient;

    public MainForm()
    {
        // Stall in grundegenskaper for fonstret
        Text = "Form1";
        ClientSize = new Size(620, 400);
        StartPosition = FormStartPosition.CenterScreen;
        BackColor = SystemColors.Control;

        // Las API-nyckel fran miljovariabel om den finns
        // Anvand annars en fallback-nyckel
        var token = Environment.GetEnvironmentVariable("BILUPPGIFTER_API_KEY")
                    ?? "jtBt2fWF8vS0v1B5EcZT9111j9YExcUfiLHq5-4xSWY";

        // Lat klienten hantera all kommunikation med Biluppgifter API
        apiClient = new BiluppgifterApiClient(token);

        // Bygg hela granssnittet och uppdatera knappstatus
        InitializeLayout();
        UpdateButtons();
    }

    private void InitializeLayout()
    {
        // Visa rubrik for registreringsnummer
        lblRegNr.Text = "RegNr";
        lblRegNr.Location = new Point(56, 44);
        lblRegNr.AutoSize = true;

        // Visa textfalt dar anvandaren skriver regnr
        txtRegNr.Location = new Point(108, 40);
        txtRegNr.Size = new Size(86, 23);

        // Tvinga inmatning till versaler for konsekvent API-anrop
        txtRegNr.CharacterCasing = CharacterCasing.Upper;

        // Uppdatera om Sok-knappen ska vara aktiv nar text andras
        txtRegNr.TextChanged += (_, _) => UpdateButtons();

        // Lat Sok-knappen trigga API-anropet
        btnSearch.Text = "Sök";
        btnSearch.Location = new Point(56, 75);
        btnSearch.Size = new Size(58, 30);
        btnSearch.Click += BtnSearch_ClickAsync;

        // Visa de viktigaste fordonsfalten i en tabell
        tlpCarInfo.Location = new Point(56, 137);
        tlpCarInfo.Size = new Size(250, 205);
        tlpCarInfo.ColumnCount = 2;
        tlpCarInfo.RowCount = 6;
        tlpCarInfo.CellBorderStyle = TableLayoutPanelCellBorderStyle.None;
        tlpCarInfo.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 50F));
        tlpCarInfo.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 50F));
        for (var i = 0; i < 6; i++)
        {
            // Skapa en rad per informationsfalt
            tlpCarInfo.RowStyles.Add(new RowStyle(SizeType.Percent, 50F));
        }

        // Lagga till alla informationsrader i tabellen
        AddInfoRow(0, "RegNr", lblValueRegNr);
        AddInfoRow(1, "Typ", lblValueType);
        AddInfoRow(2, "Märke", lblValueMake);
        AddInfoRow(3, "Modell", lblValueModel);
        AddInfoRow(4, "Årsmodell", lblValueModelYear);
        AddInfoRow(5, "Färg", lblValueColor);

        // Visa radata fran API i JSON-rutan
        txtRawJson.Location = new Point(330, 24);
        txtRawJson.Size = new Size(260, 340);
        txtRawJson.DetectUrls = true;
        txtRawJson.ScrollBars = RichTextBoxScrollBars.Vertical;
        txtRawJson.ReadOnly = true;
        txtRawJson.BorderStyle = BorderStyle.FixedSingle;
        txtRawJson.Font = new Font("Consolas", 9F, FontStyle.Regular, GraphicsUnit.Point);

        // Lagga alla kontroller pa formularet
        Controls.Add(lblRegNr);
        Controls.Add(txtRegNr);
        Controls.Add(btnSearch);
        Controls.Add(tlpCarInfo);
        Controls.Add(txtRawJson);
    }

    private void AddInfoRow(int row, string title, Label valueLabel)
    {
        // Visa etikett i vansterkolumnen, t.ex. "Marke"
        var titleLabel = new Label
        {
            Text = title,
            AutoSize = true,
            Font = new Font(Font, FontStyle.Bold),
            Anchor = AnchorStyles.Left
        };

        // Visa vardet i hogerkolumnen efter API-sokning
        valueLabel.Text = string.Empty;
        valueLabel.AutoSize = true;
        valueLabel.Anchor = AnchorStyles.Left;

        // Placera rubrik och varde pa vald rad i tabellen
        tlpCarInfo.Controls.Add(titleLabel, 0, row);
        tlpCarInfo.Controls.Add(valueLabel, 1, row);
    }

    private async void BtnSearch_ClickAsync(object? sender, EventArgs e)
    {
        // Las och normalisera inmatningen
        var regNr = txtRegNr.Text.Trim().ToUpperInvariant();

        // Validera enkelt innan anrop skickas mot API
        if (string.IsNullOrWhiteSpace(regNr))
        {
            MessageBox.Show("Du måste ange ett registreringsnummer!", "Inmatning saknas",
                MessageBoxButtons.OK, MessageBoxIcon.Information);
            return;
        }

        // Tom tidigare data sa anvandaren tydligt ser ny sokning
        ClearResultTable();

        try
        {
            // Hamta fordonsdata asynkront fran API-klienten
            var vehicle = await apiClient.GetVehicleByRegNoAsync(regNr);

            // Fyll tabellen med mottagna varden
            lblValueRegNr.Text = vehicle.RegNo;
            lblValueType.Text = vehicle.Type;
            lblValueMake.Text = vehicle.Make;
            lblValueModel.Text = vehicle.Model;
            lblValueModelYear.Text = vehicle.ModelYear;
            lblValueColor.Text = vehicle.Color;

            // Visa hela JSON-svaret till hoger
            txtRawJson.Text = vehicle.RawJson;
        }
        catch (HttpRequestException ex)
        {
            // Hantera vanligtvis 404, ogiltigt regnr eller annat HTTP-fel
            MessageBox.Show($"Registreringsnummer {regNr} hittades inte i databasen.\nMeddelande: {ex.Message}",
                "Felaktigt registreringsnummer", MessageBoxButtons.OK, MessageBoxIcon.Error);
        }
        catch (Exception ex)
        {
            // Hantera ovriga fel, t.ex. natverk, JSON eller runtime-problem
            MessageBox.Show($"Nagot gick fel vid hamtning av fordonsdata.\nMeddelande: {ex.Message}",
                "Tekniskt fel", MessageBoxButtons.OK, MessageBoxIcon.Error);
        }

        // Uppdatera knappstatus efter korning
        UpdateButtons();
    }

    // Tom bade tabellvarden och JSON-ruta fore ny sokning
    private void ClearResultTable()
    {
        lblValueRegNr.Text = string.Empty;
        lblValueType.Text = string.Empty;
        lblValueMake.Text = string.Empty;
        lblValueModel.Text = string.Empty;
        lblValueModelYear.Text = string.Empty;
        lblValueColor.Text = string.Empty;
        txtRawJson.Clear();
    }

    private void UpdateButtons()
    {
        // Hall Sok-knappen aktiv endast nar det finns inmatad text
        btnSearch.Enabled = txtRegNr.TextLength > 0;
    }
}
