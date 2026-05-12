namespace m03u02;

// Abstrakt basklass för alla fordon
public abstract class Vehicle
{
    // Privata medlem-variabler
    private string regNr = "";
    private string make = "";
    private string model = "";
    private int year;
    private bool forSale;

    // Standard-konstruktor
    public Vehicle()
    {
    }

    // Konstruktor fär alla värden
    public Vehicle(string regNr, string make, string model, int year, bool forSale)
    {
        this.RegNr = regNr;
        this.Make = make;
        this.Model = model;
        this.Year = year;
        this.ForSale = forSale;
    }

    // Properties - för att läsa & ändra fordonsdata
    public string RegNr
    {
        get { return regNr; }
        set { regNr = value; }
    }

    public string Make
    {
        get { return make; }
        set { make = value; }
    }

    public string Model
    {
        get { return model; }
        set { model = value; }
    }

    // Validera årtal (år före 1900 ska markeras som felaktigt)
    public int Year
    {
        get { return year; }
        set
        {
            if (value < 1900)
            {
                year = -1;
            }
            else
            {
                year = value;
            }
        }
    }

    public bool ForSale
    {
        get { return forSale; }
        set { forSale = value; }
    }

    // YearToString()
    public string YearToString()
    {
        if (this.year == -1)
        {
            return "felaktigt årtal";
        }
        else
        {
            return Convert.ToString(year);
        }
    }

    // ForSaleToString()
    // Skriva ut om bilen är till salu eller inte
    public string ForSaleToString()
    {
        if (this.ForSale)
        {
            return "Bilen är till salu";
        }
        else
        {
            return "Bilen är inte till salu";
        }
    }

    // ToString()
    // Förbered utskrift för bilens info
    public override string ToString()
    {
        return string.Format("\nBilinformation\nReg: {0}, {1} {2} [{3}]\n{4}", this.RegNr, this.Make, this.Model,
            this.YearToString(), this.ForSaleToString());
    }

    // ToStringList()
    // Abstrakt metod som förbereder utskrift fär bilens info
    public abstract string ToStringList();
}