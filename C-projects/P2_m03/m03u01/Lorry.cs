namespace m03u01;

public class Lorry : Vehicle
{
    // Medlemsvariabler
    private int load;

    public Lorry()
        : base()
    {
    }

    // Konstruktor med fem inmatade värden som anropar basklassens konstruktor
    public Lorry(string regNr, string make, string model, int year, bool forSale, int load)
        : base(regNr, make, model, year, forSale)
    {
        Load = load;
    }

    // Properties
    public int Load
    {
        get { return load; }
        set { load = value; }
    }

    // ToStringList()
    // Metod som förbereder utskrift av bilinformation i listform
    // Inparameter: (inga inparametrar)
    // Returvärde:Den formaterade strängen
    public override string ToStringList()
    {
        string fs;
        if (this.ForSale)
        {
            fs = "\t\tJA";
        }
        else
        {
            fs = "\t\tNEJ";
        }

        return string.Format(
            "\t{0}\t{1}\t{2}\t[{3}] {4}\tMaxlast: {5}kg.",
            this.RegNr,
            this.Make,
            this.Model,
            this.YearToString(),
            fs,
            this.Load
        );
    }

    // ToString()
    // Metod som förbereder utskrift av lastbilsobjekt
    // Inparameter: (inga inparametrar)
    // Returvärde: Den formaterade strängen
    public new string ToString()
    {
        var s = base.ToString();
        s += string.Format("\nMaxlast: {0}kg.", this.Load);
        return s;
    }
}
