namespace m03u01;

public abstract class Vehicle
{
    // Medlemsvariabler
    private string regNr = "";
    private string make = "";
    private string model = "";
    private int year;
    private bool forSale;

    // Defaultkonstruktor
    public Vehicle()
    {
    }

    // Konstruktor med fem inmatade värden
    public Vehicle(string regNr, string make, string model, int year, bool forSale)
    {
        this.RegNr = regNr;
        this.Make = make;
        this.Model = model;
        this.Year = year;
        this.ForSale = forSale;
    }

    // Properties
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
    // Metod som gör om year till en String
    // Inparameter: (inga inparametrar)
    // Returvärde: Den formaterade strängen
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
    // Metod som skriver ut om en bil är till salu eller inte
    // Inparameter: (inga inparametrar)
    // Returvärde: Den formaterade strängen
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
    // Metod som förbereder utskrift av bilinformation
    // Inparameter: (inga inparametrar)
    // Returvärde: Den formaterade strängen
    public override string ToString()
    {
        return string.Format(
            "\nBilinformation\nReg: {0}, {1} {2} [{3}]\n{4}",
            this.RegNr,
            this.Make,
            this.Model,
            this.YearToString(),
            this.ForSaleToString()
        );
    }

    // ToStringList()
    // Abstrakt metod som förbereder utskrift av bilinformation i listform
    // Inparameter: (inga inparametrar)
    // Returvärde: Den formaterade strängen
    public abstract string ToStringList();
}
