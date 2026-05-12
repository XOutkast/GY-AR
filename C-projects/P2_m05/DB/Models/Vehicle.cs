namespace DB.Models;

// Definiera abstrakt basklass för alla fordon.
public abstract class Vehicle
{
    // Initiera alla grundvärden.
    protected Vehicle(string regNr, string make, string model, int year, bool forSale)
    {
        RegNr = regNr;
        Make = make;
        Model = model;
        Year = year < 1900 ? -1 : year;
        ForSale = forSale;
    }

    // Spara och hämta registreringsnummer.
    public string RegNr { get; set; }

    // Spara och hämta märke.
    public string Make { get; set; }

    // Spara och hämta modell.
    public string Model { get; set; }

    // Spara och hämta årsmodell.
    public int Year { get; set; }

    // Spara och hämta salustatus.
    public bool ForSale { get; set; }

    // Formatera årstext och markera felaktigt år.
    public string YearText => Year == -1 ? "Felaktigt ar" : Year.ToString();

    // Definiera abstrakt fordonstyp för arvshierarkin.
    public abstract string VehicleType { get; }
}
