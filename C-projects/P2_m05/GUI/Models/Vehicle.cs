namespace GUI.Models;

// Vehicle - definiera basklass for alla fordon
public abstract class Vehicle
{
    // Initiera grundvarden
    protected Vehicle(string regNr, string make, string model, int year, bool forSale)
    {
        RegNr = regNr;
        Make = make;
        Model = model;
        Year = year < 1900 ? -1 : year;
        ForSale = forSale;
    }

    // Spara och hamta registreringsnummer
    public string RegNr { get; set; }

    // Spara och hamta marke
    public string Make { get; set; }

    // Spara och hamta modell
    public string Model { get; set; }

    // Spara och hamta arsmodell
    public int Year { get; set; }

    // Spara och hamta salustatus
    public bool ForSale { get; set; }

    // Formatera arstext och markera felaktigt ar
    public string YearText => Year == -1 ? "Felaktigt ar" : Year.ToString();

    // Definiera abstrakt fordonstyp for arvshierarkin
    public abstract string VehicleType { get; }
}